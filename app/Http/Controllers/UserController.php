<?php


namespace App\Http\Controllers;


use Exception;
use Carbon\Carbon;
use App\Models\OTP;
use App\Models\User;
use App\Helpers\Helper;
use App\Models\Pincode;
use App\Models\Service;
use App\Mail\MailSender;
use App\Models\Password;
use App\Helpers\UserSession;
use Illuminate\Http\Request;
use App\Models\ServiceProvider;
use Illuminate\Support\Facades\DB;
use App\Helpers\SubscriptionHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Testing\Fluent\Concerns\Has;
use App\Services\MediaStorage;

class UserController extends Controller
{
    protected $salt = "K4N3M4A99";
    protected $passwordLength = 4;


    
   

    /**
     * Handle user registration for mobile app
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    

    /**
     * Response telling the app to show the OTP screen. The code itself is NOT included:
     * it is only delivered by SMS / email / push, otherwise anyone could verify (or reset the
     * password of) an account they don't own. For local development only, it can be returned
     * by setting APP_ENV=local and OTP_RETURN_IN_RESPONSE=true.
     */
    private function otpPageData($otp): array
    {
        $data = ['next_page' => 'otp-page', 'autofill' => false];
        if (app()->environment('local') && filter_var(env('OTP_RETURN_IN_RESPONSE', false), FILTER_VALIDATE_BOOLEAN)) {
            $data['otp'] = (string) $otp;
            $data['autofill'] = true;
        }

        return $data;
    }

    public function registerAPI(Request $request) {
        $validationRules = [
//            'token'  => 'required|string',
            'name'  => 'required|string',
            'phone'  => 'nullable|string|min:10|max:15',
            'dob'  => 'nullable',
            'gender'  => 'nullable|string|in:male,female',
            'city'  => 'nullable|string',
            'country'  => 'required|string|min:2|max:4',
            'password'  => "required|min:{$this->passwordLength}",
        ];

        if(!empty($request->email)) {
            $validationRules['email'] = 'email';
        }

        $validator = Validator::make($request->all(), $validationRules);
        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Request Failed; {$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        // dd($request->name);

        DB::beginTransaction();
        try {
            if(env("DENY_ACCESS")) {
                throw new Exception("Registration Failed.");
            }

            $otpCode = 123456;
            # Restrict email if country is not Malawi
            $country = trim($request->country);

            if(strtolower($country) !== "mw" && empty($request->email) && env('FORCE_INTERNATIONAL_USER_EMAIL')) {
                throw new Exception("Please enter your email is required");
            }

            $channel = "app";
            $firebase_token = !empty($request->token) ? $request->token : "";
            $name = $request->name;
            $phone = $request->phone;
            $email = $request->email;
            $gender = $request->gender;
            $dob = $request->dob;

            $city = $request->city;
            $status = PENDING;
            $password = Hash::make("{$this->salt}{$request->password}");

            $query = "(phone = '{$phone}'";

            $query .= !empty($email) ? " OR email = '{$email}')" : ")";

            # Check if user already exist
            $user = User::whereRaw($query)
                ->whereNotNull("name")
                ->whereNotNull("country")
                ->whereNotNull("city")
                ->whereNotNull("password")
                ->first();

            if(!empty($user)) {
                if(!empty($email) && empty($user->email)) {
                    $user->email = $email;
                    $user->save();
                    $user->refresh();
                }

                if($user->status === ACTIVE || $user->status === INACTIVE) {
                    throw new Exception("Your email or phone is already registered by another user.");
                }
            }
            else {
                $userData = [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'gender' => $gender,
                    'dob' => $dob,
                    'country' => $country,
                    'city' => $city,
                    'firebase_token' => $firebase_token,
                    'password' => $password,
                    'status' => $status,
                    'role' => 5  //---> This is pointing to customer user::: 5
                ];
                // dd($userData)->all();
                $user = User::create($userData);
            }

            $username = (strtolower($country) === "mw" && empty($email)) ? $phone : $email;
            $usernameColumn = (strtolower($country) === "mw" && empty($email)) ? "phone" : "email";

//            $username = (strtolower($country) === "mw") ? $phone : $email;
//            $usernameColumn = (strtolower($country) === "mw") ? "phone" : "email";

            # SEND PASSWORD TO USER EMAIL;
            $currentTime = Carbon::now();
            $code = Pincode::whereRaw("ABS(TIME_TO_SEC(TIMEDIFF('{$currentTime}', created_at))) < 600")
                ->where([['username', '=', $username], ['status', '=', PENDING], ["action", "registration"]])->first();

            // Send another otp only when they no other pending otp
            if(empty($code)) {
                $code1 = Helper::GenerateUniqueNumber(100, 999);
                $code2 = Helper::GenerateUniqueNumber(100, 999);
                $otp = "{$code1}{$code2}";

                $mailMessage = "Your verification code is {$otp}, this can only be used once.";

                if($usernameColumn === "email" && env('OTP_EMAIL_ENABLED')) {
                    $channel = "email";
                    $mailView = "emails.pincode";
                    $mailSubject = "MBC Verification Code";
                    $mailSalutation = "Dear ". empty($user->name) ? $user->email : $user->name;
                    try {
                        $mail = Mail::to($user->email)->send(new MailSender("$mailSubject", "$mailSalutation", "$mailMessage", "$mailView"));
                    }
                    catch (Exception $exception) {
                        throw new Exception("We failed to send you an email, check your email settings and try again later or contact support");
                    }
                }
                else {

                    if(env('OTP_SMS_ENABLED'))
                    {
                        # send SMS if country is Malawi or Email for International
                        $channel = "sms";

                        try {
                            $sms = Helper::Post(SMS_API_BASE_URL, SMS_API_URI, array(
                                'access_key' => SMS_SERVER_KEY,
                                'phone' => $phone,
                                'message' => $mailMessage,
                            ));
                        }
                        catch (Exception $exception) {
                            throw new Exception("We failed to send you an sms, check your sms settings and try again later or contact support");
                        }
                    }
                }

                if(env('OTP_IN_APP_ENABLED') && !empty($firebase_token)){
                    $jsonNotification = json_encode([]); #empty for now
                    try {
                        Helper::PushFirebaseNotification(
                            FIREBASE_SERVER_KEY, [$firebase_token],
                            "MBC OTP Code", "MBC: {$otp} for  {$username}. Don't tap here.",
                            $jsonNotification, "default" #sound
                        );
                    }
                    catch (Exception $exception) {

                    }
                }

                # Cancel all pending OTPs
                Pincode::where([
                    ['username', '=', $username],
                    ['status', '=', PENDING]
                ])->update(['status' => EXPIRED, 'status_updated_at'=> Helper::Now()]);

                // Create account creation otp record
                try {
                    $code = Pincode::create([
                        "code" => "{$otp}",
                        'status' => PENDING,
                        'username' => $username,
                        'channel'=> $channel,
                        "action"=> "registration",
                    ]);
                }
                catch (Exception $exception) {
                    throw new Exception("Registration failed, try again.");
                }
            }

            $otpCode = $code->code;
            DB::commit();
        }
        catch (Exception $exception) {
            DB::rollBack();
            return Helper::APIResponse(0, "{$exception->getMessage()}",HTTP_FAILED);
        }

        $data = $this->otpPageData($otpCode);
        return Helper::APIResponse(1, "Enter the OTP code sent to {$username}.", HTTP_SUCCESS, $data);
    }

   
    /**
     * @api {post} /verify-otp Verify OTP
     * @apiName Verify OTP
     * @apiGroup User
     * @apiVersion 1.0.0
     * @apiDescription Verify OTP for user login/registration
     *
     * @apiParam {String} code OTP code
     * @apiParam {String} username User email or phone
     * @apiParam {String} action registration|password|login|delete
     *
     * @apiSuccess {String} message Success message
     * @apiSuccess {String} next_page The next page to navigate to
     * @apiSuccess {String} role The users role
     * @apiSuccess {String} access_token The users access token
     * @apiSuccess {String} refresh_token The users refresh token
     *
     * @apiError {String} message Error message
     * @apiErrorExample {json} Response (example):
     *     {
     *       "message": "The code you entered is invalid.",
     *       "errors": {
     *         "code": [
     *           "The code you entered is invalid."
     *         ]
     *       }
     *     }
*/


// public function registerAPI(Request $request) {
//     $validationRules = [
//         'name'  => 'required|string',
//         'phone'  => 'required|string|min:10|max:15',
//         'dob'  => 'required',
//         'gender'  => 'required|string|in:male,female',
//         'city'  => 'required|string',
//         'country'  => 'required|string|min:2|max:4',
//         'password'  => "required|min:{$this->passwordLength}",
//     ];

    
//     if (!empty($request->email)) {
//         $validationRules['email'] = 'email';
        
//     }

//     $validator = Validator::make($request->all(), $validationRules);
//     if ($validator->fails()) {
//         $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
//         return Helper::APIResponse(0, "Request Failed; {$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
//     }

//     DB::beginTransaction();
//     try {
//         if (env("DENY_ACCESS")) {
//             throw new Exception("Registration Failed.");
//         }

//         $otpCode = 123456;
//         $country = trim($request->country);

//         if (strtolower($country) !== "mw" && empty($request->email) && env('FORCE_INTERNATIONAL_USER_EMAIL')) {
//             throw new Exception("Please enter your email.");
//         }

//         $channel = "app";
//         $firebase_token = $request->token ?? "";
//         $name = $request->name;
//         $phone = $request->phone;
//         $email = $request->email;
//         $gender = $request->gender;
//         $dob = $request->dob;
//         $city = $request->city;
//         $status = PENDING;
//         $password = Hash::make("{$this->salt}{$request->password}");

//         // Check if user exists
//         $query = "(phone = '{$phone}'";
//         $query .= !empty($email) ? " OR email = '{$email}')" : ")";

//         $user = User::whereRaw($query)
//             ->whereNotNull("name")
//             ->whereNotNull("country")
//             ->whereNotNull("city")
//             ->whereNotNull("password")
//             ->first();

//         if (!empty($user)) {
//             if (!empty($email) && empty($user->email)) {
//                 $user->email = $email;
//                 $user->save();
//             }

//             if ($user->status === ACTIVE || $user->status === INACTIVE) {
//                 throw new Exception("Your email or phone is already registered by another user.");
//             }
//         } else {
//             $userData = compact(
//                 'name', 'email', 'phone', 'gender', 'dob',
//                 'country', 'city', 'firebase_token', 'password', 'status'
//             );

//             $user = User::create($userData);
//         }

//         // Determine username and column for OTP
//         $username = (strtolower($country) === "mw" && empty($email)) ? $phone : $email;
//         $usernameColumn = (strtolower($country) === "mw" && empty($email)) ? "phone" : "email";

//         // Check if an OTP exists within the last 10 minutes
//         $currentTime = Carbon::now();
//         $existingOTP = OTP::whereRaw("ABS(TIME_TO_SEC(TIMEDIFF('{$currentTime}', created_at))) < 600")
//             ->where([['username', '=', $username], ['status', '=', PENDING], ["action", "registration"]])
//             ->first();

//         if (empty($existingOTP)) {
//             $code1 = Helper::GenerateUniqueNumber(100, 999);
//             $code2 = Helper::GenerateUniqueNumber(100, 999);
//             $otp = "{$code1}{$code2}";

//             $message = "Your verification code is {$otp}, this can only be used once.";

//             if ($usernameColumn === "email" && env('OTP_EMAIL_ENABLED')) {
//                 $channel = "email";
//                 try {
//                     Mail::to($user->email)->send(new MailSender(
//                         "MBC Verification Code",
//                         "Dear " . ($user->name ?: $user->email),
//                         $message,
//                         "emails.pincode"
//                     ));
//                 } catch (Exception $exception) {
//                     throw new Exception("Failed to send email. Check email settings or contact support.");
//                 }
//             } elseif (env('OTP_SMS_ENABLED')) {
//                 $channel = "sms";
//                 try {
//                     Helper::Post(SMS_API_BASE_URL, SMS_API_URI, [
//                         'access_key' => SMS_SERVER_KEY,
//                         'phone' => $phone,
//                         'message' => $message,
//                     ]);
//                 } catch (Exception $exception) {
//                     throw new Exception("Failed to send SMS. Check SMS settings or contact support.");
//                 }
//             }

//             if (env('OTP_IN_APP_ENABLED') && !empty($firebase_token)) {
//                 try {
//                     Helper::PushFirebaseNotification(
//                         FIREBASE_SERVER_KEY,
//                         [$firebase_token],
//                         "MBC OTP Code",
//                         "MBC: {$otp} for {$username}. Don't tap here.",
//                         json_encode([]),
//                         "default"
//                     );
//                 } catch (Exception $exception) {
//                     // Handle push notification failure silently
//                 }
//             }

//             // Cancel previous OTPs and record the new one
//             OTP::where([
//                 ['phone', '=', $user-],
//                 ['status', '=', PENDING]
//             ])->update(['status' => EXPIRED, 'status_updated_at' => Helper::Now()]);

//             try {
//                 $this->RecordNewOTP($user, $otp);
//             } catch (Exception $exception) {
//                 throw new Exception("Registration failed, try again.");
//             }
//         }

//         $otpCode = $otp;
//         DB::commit();
//     } catch (Exception $exception) {
//         DB::rollBack();
//         return Helper::APIResponse(0, "{$exception->getMessage()}", HTTP_FAILED);
//     }

//     return Helper::APIResponse(1, "Enter the OTP code sent to {$username}.", HTTP_SUCCESS, ['next_page' => 'otp-page', "otp" => $otpCode, "autofill" => true]);
// }



    public function RecordNewOTP($user, $otp){
        OTP::where([['phone','=', $user->phone], ['status','=', PENDING]])
        ->update(['status' => EXPIRED]);

        OTP::create([
            "phone" => $user->phone,
            'email' => $user->email,
            "code" => "{$otp}",
            'status' => PENDING
        ]);
    }
    // private function RecordNewOTP($user, $otp)
    // {
    //     // Expire previous OTPs
    //     Pincode::where([
    //         ['username', '=', $user->email ?? $user->phone],
    //         ['status', '=', PENDING],
    //         ['action', '=', 'registration']
    //     ])->update(['status' => EXPIRED, 'status_updated_at' => Carbon::now()]);

    //     // Create new OTP record
    //     Pincode::create([
    //         "username" => $user->email ?? $user->phone,
    //         "code" => "{$otp}",
    //         "status" => PENDING,
    //         "channel" => filter_var($user->email, FILTER_VALIDATE_EMAIL) ? "email" : "sms",
    //         "action" => "registration",
    //     ]);
    // }


    public function verifyOneTimePasswordAPI(Request $request) {
        // dd($request->all());
        $validationRules = [
            'code'  => 'required|string|min:6|max:6',
            'username' => 'required',
            'action' => 'required|required|in:registration,password,login,delete',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Sorry; {$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        $validator = Validator::make($request->all(), [
            'username' => 'required|email'
        ]);

        $usernameColumn = $validator->fails() ? "phone" : "email";

        $error_code = HTTP_UNAUTHORIZED;

        DB::beginTransaction();
        try {
            $returnData = [];
            $username = $request->username;
            $action = !empty($request->action) ? "{$request->action}" : "registration";
            $userStatus = $action === "registration" ?  PENDING : ACTIVE;
            $user = User::where([[$usernameColumn, "like", "%{$username}"], ["status", $userStatus]])->first();

            if(empty($user)) {
                throw new Exception("Invalid username $usernameColumn");
            }

            if(!UserSession::DemoAccount($username)) {
                $userOTP = Pincode::selectRaw("ABS(TIME_TO_SEC(TIMEDIFF(NOW(), created_at))) seconds, user_pincodes.*")
                    ->where([
                        ['code', $request->code],
                        ['username', $username],
                        ['status', PENDING],
                        ['action', $action],
                    ])->orderBy("id", "DESC")->first();

                if (empty($userOTP)) {
                    throw new Exception("The code you entered is invalid.");
                }

                // Check if token has not expired
                $otpAge = (int)$userOTP->seconds;

                if ($otpAge > 600) {
                    $userOTP->status = EXPIRED;
                    $userOTP->status_updated_at = Helper::Timestamp();
                    $userOTP->save();
                    $userOTP->refresh();

                    $error_code = HTTP_FAILED;
                    throw new Exception("The code you entered has expired");
                }

                # Update pin code record
                $userOTP->status = VERIFIED;
                $userOTP->status_updated_at = Helper::Now();
                $user->status = ACTIVE;

                $next_page = "login";
                $message = "{$usernameColumn} verified successfully. You can now login.";
                switch ($action) {
                    case 'registration':
                        # update user email verification date
                        if($usernameColumn === "email") {
                            $user->email_verified_at = Helper::Now();
                        }
                        else {
                            $user->phone_verified_at = Helper::Now();
                        }
                        $next_page = "home";
                        break;
                    case 'password':
                        //Update user Password
                        $user->password = $userOTP->password;
                        //logout user
                        UserSession::LogoutAPI($user);
                        break;
                    case "delete":
                        $user->status = INACTIVE;
                        break;
                    case "login":
                        # create authentication access token for the user
                        $loginData = $this->createAPISession($user);
                        $returnData = array_merge($returnData,$loginData);
                    default: break;
                }


                $userOTP->save();
                $userOTP->refresh();

                if(!empty($userOTP->token)) {
                    $user->firebase_token = $userOTP->token;
                }

                $user->save();
                $user->refresh();

                # Get user roles
                $roles =  $user->getRoleNames();
                if(!isset($roles[0])) {
                    $user->assignRole("Mobile App User");
                }
            }

            $role = $user->getRoleNames()[0];

            if($next_page === "home") {
                # create authentication access token for the user
                $loginData = $this->createAPISession($user);
                $returnData = array_merge($returnData,$loginData);
                $user->save();
            }

            DB::commit();
        }
        catch (Exception $e) {
            DB::rollBack();
            return Helper::APIResponse(0, "{$e->getMessage()} ", $error_code);
        }

        $data = compact('role', 'next_page');
        $data = array_merge($data, $returnData);

        return Helper::APIResponse(1, $message, HTTP_SUCCESS, $data);
    }


    /**
     * Verifies a one-time password (OTP) for a user attempting a password-related action.
     *
     * This function validates the OTP and username provided in the request. It determines
*/

    public function verifyOneTimePasswordAPI1(Request $request) {
        // Define validation rules for the request data
        $validationRules = [
            'code' => 'required|string|min:6|max:6',  // OTP code must be exactly 6 characters
            'username' => 'required',  // The username (email or phone) of the user
            'action' => 'required|in:password',  // The action is strictly 'password' for this case
        ];

        // Validate the request data against the rules
        $validator = Validator::make($request->all(), $validationRules);

        // Handle validation failure
        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Sorry; {$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }

        // Determine if the username is an email or a phone number
        $validator = Validator::make($request->all(), [
            'username' => 'required|email'
        ]);

        // If the username is not an email, assume it's a phone number
        $usernameColumn = $validator->fails() ? "phone" : "email";

        // Default error code in case of failures
        $error_code = HTTP_UNAUTHORIZED;

        DB::beginTransaction();  // Start a database transaction to ensure consistency

        try {
            $username = $request->username;
            $action = $request->action;  // The action is expected to be 'password'

            // Find the user by the provided username (either email or phone)
            $user = User::where([[$usernameColumn, "like", "%{$username}"], ["status", ACTIVE]])->first();

            // If no user is found, throw an exception
            if (empty($user)) {
                throw new Exception("Invalid username $usernameColumn");
            }

            // Check for OTP verification (Only for the action 'password')
            $userOTP = Pincode::selectRaw("ABS(TIME_TO_SEC(TIMEDIFF(NOW(), created_at))) seconds, user_pincodes.*")
                ->where([
                    ['code', $request->code],  // OTP code
                    ['username', $username],  // The username (email/phone)
                    ['status', PENDING],  // The OTP status must be 'pending'
                    ['action', 'password'],  // The action must be 'password'
                ])
                ->orderBy("id", "DESC")  // Get the latest OTP
                ->first();

            // If no OTP is found, throw an exception
            if (empty($userOTP)) {
                throw new Exception("The code you entered is invalid.");
            }

            // Check if the OTP has expired (older than 10 minutes)
            $otpAge = (int)$userOTP->seconds;
            if ($otpAge > 600) {
                // Mark the OTP as expired and save the record
                $userOTP->status = EXPIRED;
                $userOTP->status_updated_at = Helper::Timestamp();
                $userOTP->save();
                $userOTP->refresh();  // Refresh the OTP record

                $error_code = HTTP_FAILED;
                throw new Exception("The code you entered has expired.");
            }

            // If OTP is valid and not expired, mark it as VERIFIED
            $userOTP->status = VERIFIED;
            $userOTP->status_updated_at = Helper::Now();
            $userOTP->save();
            $userOTP->refresh();

            // Return a success message indicating OTP verification was successful
            DB::commit();  // Commit the transaction
            return Helper::APIResponse(1, "OTP verified successfully.", HTTP_SUCCESS, []);
        }
        catch (Exception $e) {
            // In case of any error, roll back the transaction
            DB::rollBack();
            return Helper::APIResponse(0, "{$e->getMessage()}", $error_code);
        }
    }


public function verifyOneTimePassword(Request $request) {
    // Validation rules for incoming request
    $validationRules = [
        'code' => 'required|string|min:6|max:6',  // OTP code must be exactly 6 characters
        'username' => 'required|string',           // Email or phone
        'action' => 'required|in:password',        // Action must be 'password'
    ];

    $validator = Validator::make($request->all(), $validationRules);

    if ($validator->fails()) {
        $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
        return Helper::APIResponse(0, "Sorry; {$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
    }

    DB::beginTransaction();  // Start a transaction

    try {
        $username = trim($request->username);
        $action = $request->action;

        // Determine if username is email or phone
        $usernameColumn = filter_var($username, FILTER_VALIDATE_EMAIL) ? "email" : "phone";

        // Find active user
        $user = User::where($usernameColumn, $username)
                    ->where('status', ACTIVE)
                    ->first();

        if (empty($user)) {
            throw new Exception("Invalid username {$usernameColumn}");
        }

        // Find OTP
        $userOTP = Pincode::selectRaw("ABS(TIME_TO_SEC(TIMEDIFF(NOW(), created_at))) as seconds, user_pincodes.*")
            ->where([
                ['code', $request->code],
                ['username', $username],
                ['status', PENDING],
                ['action', $action],
            ])
            ->orderBy("id", "DESC")
            ->first();

        if (empty($userOTP)) {
            throw new Exception("The code you entered is invalid.");
        }

        // Check OTP expiry (older than 10 minutes)
        $otpAge = (int)$userOTP->seconds;
        if ($otpAge > 600) {
            $userOTP->status = EXPIRED;
            $userOTP->status_updated_at = Helper::Timestamp();
            $userOTP->save();
            throw new Exception("The code you entered has expired.");
        }

        // OTP is valid: mark as verified
        $userOTP->status = VERIFIED;
        $userOTP->status_updated_at = Helper::Now();
        $userOTP->save();

        DB::commit();

        return Helper::APIResponse(1, "OTP verified successfully.", HTTP_SUCCESS, []);

    } catch (Exception $e) {
        DB::rollBack();
        return Helper::APIResponse(0, $e->getMessage(), HTTP_FAILED);
    }
}


    public function verifyOneTimePasswordAPI2(Request $request) {
        // Define validation rules for the request data
        $validationRules = [
            'code' => 'required|string|min:6|max:6',  // OTP code must be exactly 6 characters
            'username' => 'required',  // The username (email or phone) of the user
            'action' => 'required|in:password',  // The action is strictly 'password' for this case
        ];

        // Validate the request data against the rules
        $validator = Validator::make($request->all(), $validationRules);

        // Handle validation failure
        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Sorry; {$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }

        // Determine if the username is an email or a phone number
        $validator = Validator::make($request->all(), [
            'username' => 'required|email'
        ]);

        // If the username is not an email, assume it's a phone number
        $usernameColumn = $validator->fails() ? "phone" : "email";

        // Default error code in case of failures
        $error_code = HTTP_UNAUTHORIZED;

        DB::beginTransaction();  // Start a database transaction to ensure consistency

        try {
            $username = $request->username;
            $action = $request->action;  // The action is expected to be 'password'

            // Find the user by the provided username (either email or phone)
            $user = User::where([[$usernameColumn, "like", "%{$username}"], ["status", ACTIVE]])->first();

            // If no user is found, throw an exception
            if (empty($user)) {
                throw new Exception("Invalid username $usernameColumn");
            }

            // Check for OTP verification (Only for the action 'password')
            $userOTP = Pincode::selectRaw("ABS(TIME_TO_SEC(TIMEDIFF(NOW(), created_at))) seconds, user_pincodes.*")
                ->where([
                    ['code', $request->code],  // OTP code
                    ['username', $username],  // The username (email/phone)
                    ['status', PENDING],  // The OTP status must be 'pending'
                    ['action', 'password'],  // The action must be 'password'
                ])
                ->orderBy("id", "DESC")  // Get the latest OTP
                ->first();

            // If no OTP is found, throw an exception
            if (empty($userOTP)) {
                throw new Exception("The code you entered is invalid.");
            }

            // Check if the OTP has expired (older than 10 minutes)
            $otpAge = (int)$userOTP->seconds;
            if ($otpAge > 600) {
                // Mark the OTP as expired and save the record
                $userOTP->status = EXPIRED;
                $userOTP->status_updated_at = Helper::Timestamp();
                $userOTP->save();
                $userOTP->refresh();  // Refresh the OTP record

                $error_code = HTTP_FAILED;
                throw new Exception("The code you entered has expired.");
            }

            // If OTP is valid and not expired, mark it as VERIFIED
            $userOTP->status = VERIFIED;
            $userOTP->status_updated_at = Helper::Now();
            $userOTP->save();
            $userOTP->refresh();

            // Proceed to update the user's password (assuming the new password is part of the OTP request)
            if (!empty($request->new_password)) {
                $user->password = bcrypt($request->new_password);  // Hash the new password
                $user->save();  // Save the updated password
            } else {
                throw new Exception("New password is required.");
            }

            // Return a success message with the updated data
            DB::commit();  // Commit the transaction
            return Helper::APIResponse(1, "Your password has been updated successfully.", HTTP_SUCCESS, []);
        }
        catch (Exception $e) {
            // In case of any error, roll back the transaction
            DB::rollBack();
            return Helper::APIResponse(0, "{$e->getMessage()}", $error_code);
        }
    }

    private function createAPISession(&$user) {
        # create authentication access token for the user
        $access_token = $user->createToken('auth_token')->plainTextToken;
        $token_type = 'Bearer';

        $session_token = "{$token_type} {$access_token}";

        $headers = [
            "Accept"=> "application/json",
            "Authorization"=> $session_token
        ];

        $loginData = compact('access_token', 'token_type', 'session_token', 'headers');
        # update user mobile app login counter
        $user->total_app_logins = (int) $user->total_app_logins + 1;

        return $loginData;
    }

    public function resendOneTimePassword(Request $request)
    {
        $validationRules = [
            'action'   => 'required|string|in:registration,password',
            'username' => 'required|string',
        ];

        // Validate request data
        $validator = Validator::make($request->all(), $validationRules);
        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Request Failed; {$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }

        DB::beginTransaction();
        try {
            $username = $request->username;
            $action = $request->action;

            // Check if the username is an email or phone number
            $isEmail = filter_var($username, FILTER_VALIDATE_EMAIL); // Determine if username is an email

            // Check if the username exists in the database (either email or phone)
            $userExists = User::where(function ($query) use ($username) {
                $query->where('email', $username)
                    ->orWhere('phone', $username);
            })->exists();

            // If the user does not exist in the database, return an error
            if (!$userExists) {
                return Helper::APIResponse(0, "The username is not registered. Please provide a valid email or phone number.", HTTP_NOT_FOUND);
            }

            // Check if there is an existing pending OTP for the given username and action
            $existingOtp = Pincode::where('username', $username)
                ->where('status', PENDING)
                ->where('action', $action)
                ->first();

            // If an OTP already exists and is still pending, resend it
            if ($existingOtp) {
                $otp = $existingOtp->code; // Reuse the existing OTP if still valid
            } else {
                // Generate a new OTP if none exists or the old one has expired
                $otp1 = Helper::GenerateUniqueNumber(100, 999);
                $otp2 = Helper::GenerateUniqueNumber(100, 999);
                $otp = "{$otp1}{$otp2}";

                $mailMessage = "Your verification code is {$otp}, this can only be used once.";

                if ($isEmail && env('OTP_EMAIL_ENABLED')) {
                    // Send OTP to email
                    $mailView = "emails.pincode";
                    $mailSubject = "MBC Verification Code";
                    $mailSalutation = "Dear User";
                    try {
                        // Send the OTP email
                        Mail::to($username)->send(new MailSender($mailSubject, $mailSalutation, $mailMessage, $mailView));
                    } catch (Exception $exception) {
                        throw new Exception("We failed to send you an email, check your email settings and try again later or contact support.");
                    }
                } elseif (!$isEmail && env('OTP_SMS_ENABLED')) {
                    // If it's a phone number, send OTP via SMS
                    try {
                        $smsMessage = "Your verification code is {$otp}.";
                        $sms = Helper::Post(SMS_API_BASE_URL, SMS_API_URI, array(
                            'access_key' => SMS_SERVER_KEY,
                            'phone' => $username,
                            'message' => $smsMessage,
                        ));
                    } catch (Exception $exception) {
                        throw new Exception("We failed to send you an SMS, check your SMS settings and try again later or contact support.");
                    }
                } else {
                    throw new Exception("OTP channel (email or SMS) is not enabled.");
                }

                // Expire any existing OTP
                Pincode::where('username', $username)
                    ->where('status', PENDING)
                    ->where('action', $action)
                    ->update(['status' => EXPIRED]);

                // Create a new OTP record
                Pincode::create([
                    'code' => $otp,
                    'status' => PENDING,
                    'username' => $username,
                    'action' => $action,
                    'channel' => $isEmail ? 'email' : 'sms',
                ]);
            }

            // Commit the transaction
            DB::commit();

            // Return success response with OTP details
            $data = $this->otpPageData($otp);
            return Helper::APIResponse(1, "Enter the OTP code sent to {$username}.", HTTP_SUCCESS, $data);
        } catch (Exception $exception) {
            // Rollback in case of any error
            DB::rollBack();
            return Helper::APIResponse(0, "{$exception->getMessage()}", HTTP_FAILED);
        }
    }


    public function resendOneTimePassword2(Request $request)
    {
        $validationRules = [
            'action'   => 'required|string|in:registration,password',
            'username' => 'required|string', 
        ];

        // Validate request data
        $validator = Validator::make($request->all(), $validationRules);
        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Request Failed; {$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }

        DB::beginTransaction();
        try {
            $username = $request->username;
            $action = $request->action;

            // Check if the username is an email or phone number
            $isEmail = filter_var($username, FILTER_VALIDATE_EMAIL); // Determine if username is an email

            // Check if there is an existing pending OTP for the given username and action
            $existingOtp = Pincode::where('username', $username)
                ->where('status', PENDING)
                ->where('action', $action)
                ->first();

            // If an OTP already exists and is still pending, resend it
            if ($existingOtp) {
                $otp = $existingOtp->code; // Reuse the existing OTP if still valid
            } else {
                // Generate a new OTP if none exists or the old one has expired
                $otp1 = Helper::GenerateUniqueNumber(100, 999);
                $otp2 = Helper::GenerateUniqueNumber(100, 999);
                $otp = "{$otp1}{$otp2}";

                $mailMessage = "Your verification code is {$otp}, this can only be used once.";

                if ($isEmail && env('OTP_EMAIL_ENABLED')) {
                    // Send OTP to email
                    $mailView = "emails.pincode";
                    $mailSubject = "MBC Verification Code";
                    $mailSalutation = "Dear User";
                    try {
                        // Send the OTP email
                        Mail::to($username)->send(new MailSender($mailSubject, $mailSalutation, $mailMessage, $mailView));
                    } catch (Exception $exception) {
                        throw new Exception("We failed to send you an email, check your email settings and try again later or contact support.");
                    }
                } elseif (!$isEmail && env('OTP_SMS_ENABLED')) {
                    // If it's a phone number, send OTP via SMS
                    try {
                        $smsMessage = "Your verification code is {$otp}.";
                        $sms = Helper::Post(SMS_API_BASE_URL, SMS_API_URI, array(
                            'access_key' => SMS_SERVER_KEY,
                            'phone' => $username,
                            'message' => $smsMessage,
                        ));
                    } catch (Exception $exception) {
                        throw new Exception("We failed to send you an SMS, check your SMS settings and try again later or contact support.");
                    }
                } else {
                    throw new Exception("OTP channel (email or SMS) is not enabled.");
                }

                Pincode::where('username', $username)
                    ->where('status', PENDING)
                    ->where('action', $action)
                    ->update(['status' => EXPIRED]);

                // Create a new OTP record
                Pincode::create([
                    'code' => $otp,
                    'status' => PENDING,
                    'username' => $username,
                    'action' => $action,
                    'channel' => $isEmail ? 'email' : 'sms',
                ]);
            }

            // Commit the transaction
            DB::commit();

            // Return success response with OTP details
            $data = $this->otpPageData($otp);
            return Helper::APIResponse(1, "Enter the OTP code sent to {$username}.", HTTP_SUCCESS, $data);
        } catch (Exception $exception) {
            // Rollback in case of any error
            DB::rollBack();
            return Helper::APIResponse(0, "{$exception->getMessage()}", HTTP_FAILED);
        }
    }

    public function resendOneTimePassword1(Request $request) {
        $validationRules = [
            'username' => 'required|string',
            "action"=> 'required|string'
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Request Failed; {$validation_error}", HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        $validator = Validator::make($request->all(), [
            'username' => 'required|email'
        ]);

        $usernameColumn = $validator->fails() ? "phone" : "email";

        try {
            $phone = $request->phone;
            $user = User::where("{$usernameColumn}", $phone)->first();

            if (empty($user)) {
                throw new Exception("Invalid user {$usernameColumn}");
            }

            $userOTP = Pincode::where([
                ['username', $user->id],
                ['status', PENDING],
            ])->first();

            if (empty($userOTP)) {
                throw new Exception("Sorry, {$request->phone} did not request for OTP code before.");
            }

            $response_code = HTTP_SUCCESS;

            if ($usernameColumn === "email") {
                $newOTP = $this->sendSMS($phone, $user, true);
                $message = "We have resent the OTP code to {$phone}, check your mailbox.";
            } else {
                $newOTP = $this->sendSMS($phone, $user);
                $message = "OTP SMS is sent to {$phone}";
            }

            // If OTP sending failed
            if ($newOTP !== true) {
                if ((int) $this->otpExceptionCode === 1) {
                    $message = "Please use the OTP code that was sent to you a few minutes ago. If not received yet, keep waiting.";
                } else {
                    $response_code = HTTP_NOT_COMPLETED;
                    $message = "Sorry, your registration failed. Please try again later.";
                    throw new Exception($message);
                }
            }

            return Helper::APIResponse(1, $message, $response_code);
        } catch (Exception $e) {
            // Alternative exception handling
            \Log::error('Error in resendOneTimePassword: ' . $e->getMessage(), ['exception' => $e]);

            return Helper::APIResponse(0, "An unexpected error occurred. Please try again later.", HTTP_UNPROCESSABLE, []);
        }
    }

  


    /**
     * Handles user login requests by validating the provided credentials
     * and authenticating the user.
     *
     * @param Request $request The HTTP request object containing 'username' and 'password' fields.
     * 
     * @return \Illuminate\Http\JsonResponse A JSON response indicating success or failure of the login attempt,
     *                                      including an authentication token on success.
     *
     * @throws \Exception If the login process encounters validation errors or authentication fails.
     */


    // public function loginAPI(Request $request) {
    //     $validationRules = [
    //         'password'  => "required|min:{$this->passwordLength}",
    //         'username' => 'required',
    //     ];

    //     $validator = Validator::make($request->all(), $validationRules);

    //     if($validator->fails()) {
    //         $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
    //         return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
    //     }

    //     $validator = Validator::make($request->all(), [
    //         'username' => 'required|email'
    //     ]);

    //     $usernameColumn = $validator->fails() ? "phone" : "email";
    //     $error_code = HTTP_UNAUTHORIZED;
    //     try {
    //         if(env("DENY_ACCESS")) {
    //             throw new Exception("Login Failed.");
    //         }

    //         $username = $request->username;
    //         $password = "{$this->salt}{$request->password}";
    //         try {
    //             $user = User::where([[$usernameColumn, "like", "%{$username}"]])->first();
    //             if (!$user) {
    //                 throw new Exception("Invalid username/phone/email");
    //             }
    //         }
    //         catch (Exception $exception) {
    //             throw new Exception("Invalid username/phone/email");
    //         }

    //         if (!Auth::attempt(["{$usernameColumn}" => $username, 'password' => $password])) {
    //             if(!Auth::attempt(["{$usernameColumn}" => $username, 'password' => $request->password])){
    //                 throw new Exception("Invalid login Password");
    //             }
    //         }

    //         if ($user->status !== ACTIVE) {
    //             throw new Exception("You are not allowed to use the app");
    //         }

    //         # create authentication access token for the user
    //         $access_token = $user->createToken('auth_token')->plainTextToken;
    //         $token_type = 'Bearer';

    //         $session_token = "{$token_type} {$access_token}";

    //         $headers = [
    //             "Accept"=> "application/json",
    //             "Authorization"=> $session_token
    //         ];

    //         $role = $user->getRoleNames()[0];

    //         # update user mobile app login counter
    //         $user->total_app_logins = (int) $user->total_app_logins + 1;
    //         $user->save();
    //     }
    //     catch (Exception $exception) {
    //         return Helper::APIResponse(0, "{$exception->getMessage()} ", $error_code);
    //     }

    //     $data = compact('headers', 'role', 'access_token', 'token_type', 'session_token');
    //     return Helper::APIResponse(1, "Login Successful", HTTP_SUCCESS, $data);
    // }


    public function loginAPI(Request $request) {
        $validationRules = [
            'password'  => "required|min:{$this->passwordLength}",
            'username' => 'required',
        ];
    
        $validator = Validator::make($request->all(), $validationRules);
    
        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }
    
        $validator = Validator::make($request->all(), [
            'username' => 'required|email'
        ]);
    
        $usernameColumn = $validator->fails() ? "phone" : "email";
        $error_code = HTTP_UNAUTHORIZED;
    
        try {
            if (env("DENY_ACCESS")) {
                throw new Exception("Login Failed.");
            }
    
            $username = $request->username;
            $password = "{$this->salt}{$request->password}";
    
            $user = User::where($usernameColumn, "like", "%{$username}%")->first();
            if (!$user) {
                throw new Exception("Invalid username/phone/email");
            }
    
            if (!Auth::attempt([$usernameColumn => $username, 'password' => $password]) &&
                !Auth::attempt([$usernameColumn => $username, 'password' => $request->password])) {
                throw new Exception("Invalid login Password");
            }
    
            if ($user->status !== ACTIVE) {
                throw new Exception("You are not allowed to use the app");
            }
    
            # Create authentication access token
            $access_token = $user->createToken('auth_token')->plainTextToken;
            $token_type = 'Bearer';
            $session_token = "{$token_type} {$access_token}";
    
            $headers = [
                "Accept" => "application/json",
                "Authorization" => $session_token
            ];
    
            $user->total_app_logins = (int) $user->total_app_logins + 1;
            $user->save();
    
            # Determine User Role based on the 'role' column in users table
            $role_type = null;
    
            switch ($user->role) {
                case 4:
                    $role_type = 'Mobile Admin';
                    break;
                case 5:
                    
                    $role_type = 'Customer';
                    break;
                default:
                    $role_type = 'Unknown';
            }
            
        } catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()}", $error_code);
        }
    
        $data = compact('headers', 'role_type', 'access_token', 'token_type', 'session_token');
        return Helper::APIResponse(1, "Login Successful", HTTP_SUCCESS, $data);
    }

    

    /**
     * POST /api/heartbeat
     * Called by the mobile app every ~60s while in the foreground (and on resume).
     * Records presence in users.last_seen_at.
     */
    public function heartbeatAPI(Request $request) {
        $now = now();

        // Don't bump users.updated_at every minute: the column has
        // ON UPDATE CURRENT_TIMESTAMP, so keep its current value explicitly
        DB::table('users')->where('id', $request->user()->id)->update([
            'last_seen_at' => $now,
            'updated_at' => DB::raw('`updated_at`'),
        ]);

        return Helper::APIResponse(1, "Heartbeat received", HTTP_OK, [
            'last_seen_at' => $now->toIso8601String(),
            'next_heartbeat_in' => 60,
        ]);
    }

    public function logoutAPI(Request $request) {
        try {
            UserSession::LogoutAPI($request->user());
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, $exception->getMessage(), HTTP_FAILED);
        }

        return Helper::APIResponse(1, "Logout Successful", HTTP_SUCCESS);
    }

    public function userProfileAPI(Request $request) {
        try {
            $profile = $request->user();
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()} ", HTTP_FAILED);
        }

        $profile->paid = SubscriptionHelper::UserHasActiveSubscription($profile);

        $data = compact('profile');

        return Helper::APIResponse(1, "User profile retrieved", HTTP_SUCCESS, $data);
    }

    public function userProfileAPI2(Request $request) {
        try {
            $data = $request->user();
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()} ", HTTP_FAILED);
        }

        $data->paid = SubscriptionHelper::UserHasActiveSubscription($data);


        return ($data->toArray());
    }


    public function updateFirebaseTokenAPI(Request $request) {
        $validationRules = [
            'firebase_token'  => 'required|string',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }
        try {
            $user = $request->user();
            $user->firebase_token = "{$request->firebase_token}";
            $user->save();
            $user->refresh();
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()} ", HTTP_FAILED);
        }

        return Helper::APIResponse(1, "Firebase token updated successfully", HTTP_SUCCESS);
    }

    public function index(Request $request) {
        $search = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        // Paginate on the server: the users table holds every app user.
        $users = User::with('roles:id,name')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'LIKE', "%{$search}%")
                        ->orWhere('email', 'LIKE', "%{$search}%")
                        ->orWhere('phone', 'LIKE', "%{$search}%");
                });
            })
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderBy('created_at', 'desc')
            ->paginate(25)
            ->withQueryString();

        // One round trip for all the summary numbers (the database is remote; each query costs ~0.4s).
        $agg = \Illuminate\Support\Facades\DB::selectOne(
            "SELECT COUNT(*) AS total,
                    SUM(created_at >= ?) AS this_month,
                    SUM(status = 'active') AS active,
                    (SELECT COUNT(DISTINCT mhr.model_id)
                       FROM model_has_roles mhr JOIN roles r ON r.id = mhr.role_id
                      WHERE mhr.model_type = ? AND r.guard_name = 'web' AND r.name NOT IN ('Mobile App User')
                        AND EXISTS (SELECT 1 FROM users u2 WHERE u2.id = mhr.model_id)) AS staff
               FROM users",
            [now()->startOfMonth(), User::class]
        );
        $stats = [
            'total'     => (int) $agg->total,
            'thisMonth' => (int) $agg->this_month,
            'active'    => (int) $agg->active,
            'staff'     => (int) $agg->staff,
        ];
        $statuses = User::query()->whereNotNull('status')->distinct()->orderBy('status')->pluck('status');

        return view('users.index', compact('users', 'stats', 'search', 'status', 'statuses'));
    }


    public function changePasswordAPI(Request $request) {
        $validationRules = [
            'current_password'=> "required|min:{$this->passwordLength}",
            'new_password'=> "required|min:{$this->passwordLength}",
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        try {
            $user = $request->user();

            if(!Hash::check("{$request->current_password}", $user->password)) {
                throw new Exception('Current Password is invalid');
            }

            $user->password = Hash::make("{$this->salt}{$request->new_password}");
            $user->save();
            $user->refresh();

            //logout user
            UserSession::LogoutAPI($user);
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()}",HTTP_FAILED, ['errors'=> $exception->getMessage()]);
        }

        return Helper::APIResponse(1, "Password updated successfully, you have to login again.",HTTP_SUCCESS, ['next_page'=> 'login','payload'=> $request->all()]);
    }

    public function resetPasswordAPI(Request $request) {
        // Validation rules
        $validationRules = [
            'username' => 'required',
            'new_password' => 'required|string|min:8',
        ];

        // Validate the request
        $validator = Validator::make($request->all(), $validationRules);

        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }

        try {
            // Retrieve the username from the request
            $username = $request->username;

            // Determine if the username is an email or a phone number
            $usernameColumn = filter_var($username, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

            // Retrieve the user based on either email or phone number
            $user = User::where($usernameColumn, $username)->first();

            if (empty($user)) {
                throw new Exception('Username not registered');
            }

            // Hash the new password
            $hashedPassword = Hash::make($request->new_password);

            // Update the user's password
            $user->update(['password' => $hashedPassword]);

            return Helper::APIResponse(1, "Password reset successfully.", HTTP_SUCCESS, ['payload' => $request->all()]);

        } catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()}", HTTP_FAILED, ['errors' => $exception->getMessage()]);
        }
    }

    public function resetPasswordAPI1(Request $request) {
        $validationRules = [
            'username'  => 'required',
            'new_password'  => 'required|string|min:8',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        $validator = Validator::make($request->all(), [
            'username' => 'required|email'
        ]);

        $usernameColumn = $validator->fails() ? "phone" : "email";

        try {
            $username = $request->username;
            $user = User::where("email", $username)->orWhere("phone", $username)->first();

            if(empty($user)) {
                throw new Exception('Username not registered');
            }

            $password = Hash::make("{$request->new_password}");
            # SEND PASSWORD TO USER EMAIL;
            $currentTime = Carbon::now();
            $code = Pincode::whereRaw("TIME_TO_SEC(TIMEDIFF('{$currentTime}', created_at)) < 600")
                ->where([['username', '=', $username], ['status', '=', PENDING], ["action", "password"]])->first();

            // Send another otp only when they no other pending otp
            if(empty($code)) {
                $code1 = Helper::GenerateUniqueNumber(100, 999);
                $code2 = Helper::GenerateUniqueNumber(100, 999);
                $otp = "{$code1}{$code2}";
                $code = $otp;

                $mailMessage = "Your Password Reset verification code is {$otp}, this can only be used once.";

                if($usernameColumn === "email") {
                    $channel = "email";
                    $mailView = "emails.pincode";
                    $mailSubject = "MBC Verification Code";
                    $mailSalutation = "Dear ". empty($user->name) ? $user->email : $user->name;
                    $mail = Mail::to($user->email)->send(new MailSender("$mailSubject", "$mailSalutation", "$mailMessage", "$mailView"));
                }
                else {
                    # send SMS if country is Malawi or Email for International
                    $channel = "sms";
                    $sms = Helper::Post(SMS_API_BASE_URL, SMS_API_URI, array(
                        'access_key' => SMS_SERVER_KEY,
                        'phone' => $username,
                        'message' => $mailMessage,
                    ));
                }

                # Cancel all pending OTPs
                Pincode::where([
                    ['username', '=', $username],
                    ['status', '=', PENDING]
                ])->update(['status' => EXPIRED, 'status_updated_at'=> Helper::Now()]);

                // Create account creation otp record
                $code = Pincode::create([
                    "code" => "{$otp}",
                    'status' => PENDING,
                    'username' => $username,
                    'channel'=> $channel,
                    "action"=> "password",
                    "password"=> Hash::make($password = "{$this->salt}{$request->new_password}"), #"{$request->new_password}"
                ]);
            }
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()}",HTTP_FAILED, ['errors'=> $exception->getMessage()]);
        }

        return Helper::APIResponse(1,
            "We have sent otp code to {$username}.",
            HTTP_SUCCESS, ['next_page'=> 'otp', 'code'=> $code, 'payload'=> $request->all()]
        );
    }

public function updateUserProfileAPI(Request $request) {
    // Reject malformed values (e.g. SQL LIKE wildcards such as "%") and
    // email/phone already used by another account.
    $profileValidator = Validator::make($request->all(), [
        'email' => ['nullable', 'email', 'max:255', \Illuminate\Validation\Rule::unique('users', 'email')->ignore($request->user()->id)],
        'phone' => ['nullable', 'string', 'regex:/^\+?[0-9\s\-()]{9,20}$/', \Illuminate\Validation\Rule::unique('users', 'phone')->ignore($request->user()->id)],
        // ISO country code, same rule as registration (required once for Google sign-ups)
        'country' => ['nullable', 'string', 'min:2', 'max:4', 'regex:/^[A-Za-z]+$/'],
        'gender' => ['nullable', 'string', 'in:male,female,Male,Female,MALE,FEMALE'],
    ], [
        'phone.regex' => 'The phone number may only contain digits, spaces, dashes, brackets and a leading +.',
        'email.unique' => 'This email is already registered to another account.',
        'phone.unique' => 'This phone number is already registered to another account.',
    ]);

    if ($profileValidator->fails()) {
        $validation_error = Helper::FirstValidationError($profileValidator->errors()->toArray());
        return Helper::APIResponse(0, "{$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $profileValidator->errors()]);
    }

    try {
        $profile = $request->user();

        if (!empty($request->name)) {
            $profile->name = trim(ucwords($request->name));
        }

        if (!empty($request->phone)) {
            $profile->phone = trim($request->phone);
        }

        if (!empty($request->country)) {
            $profile->country = strtoupper(trim($request->country));
        }

	 // Update gender if provided and currently empty
            if (!empty($request->gender) && empty($profile->gender)) {
                $profile->gender = strtolower(trim($request->gender));
            }

            // Update city if provided && currently empty
            if (!empty($request->city) && empty($profile->city)) {
                $profile->city = trim($request->city);
            }
       
	 if (!empty($request->email)) {
            $profile->email = trim($request->email);
        }

        if (!empty($request->dob)) {
            $profile->dob = Carbon::parse($request->dob)->format('Y-m-d');
        }

        if ($request->hasFile('image')) {
            $request->validate([
                'image' => 'image|mimes:jpeg,png,jpg,gif|max:2048',
            ]);

            // Unique name per user (the old timestamp-only name let two users overwrite each other's photo).
            $oldPhoto = $profile->profile_photo_path;
            $profile->profile_photo_path = MediaStorage::store($request->file('image'), 'users/avatars', (string) $profile->id);
        }

        $profile->save();
        if (isset($oldPhoto)) {
            MediaStorage::delete($oldPhoto);
        }
        $profile->refresh();

    } catch (Exception $exception) {
        return Helper::APIResponse(0, $exception->getMessage(), HTTP_FAILED, ['errors' => $exception->getMessage()]);
    }

    return Helper::APIResponse(1, "Profile updated successfully", HTTP_SUCCESS, $profile->toArray());
}

    /**
     * PATCH /api/profile/country
     * Sets the country on the authenticated user's profile.
     * Used by the mobile country gate after Google sign-up (needs_country = true).
     */
    public function updateCountryAPI(Request $request) {
        $validator = Validator::make($request->all(), [
            // ISO country code, same rule as registration (e.g. "MW")
            'country' => ['required', 'string', 'min:2', 'max:4', 'regex:/^[A-Za-z]+$/'],
        ]);

        if ($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}", HTTP_UNPROCESSABLE, ['errors' => $validator->errors()]);
        }

        try {
            $user = $request->user();
            $user->country = strtoupper(trim($request->country));
            $user->save();
            $user->refresh();
        }
        catch (Exception $exception) {
            return Helper::APIResponse(0, "Failed to update country", HTTP_FAILED);
        }

        $profile = $user;
        $needs_country = false;

        return Helper::APIResponse(1, "Country updated successfully", HTTP_SUCCESS, compact('profile', 'needs_country'));
    }

    public function updateUserProfileAPI1(Request $request) {
        try {
            $profile = $request->user();

            // Update name if provided
            if (!empty($request->name)) {
                $profile->name = trim(ucwords($request->name));
            }

            // Update phone if provided and currently empty
            if (!empty($request->phone) && empty($profile->phone)) {
                $profile->phone = trim($request->phone);
            }

            // Update email if provided and currently empty
            if (!empty($request->email) && empty($profile->email)) {
                $profile->email = trim($request->email);
            }

            // Update DOB if provided
            if (!empty($request->dob)) {
                $profile->dob = trim($request->dob);  //(format, 'Y-m-d')
            }

            // Update Profile Picture
            if ($request->hasFile('image')) {
                // Validate the image
                $request->validate([
                    'image' => 'image|mimes:jpeg,png,jpg,gif|max:2048', // Max size 2MB
                ]);

                $oldPhoto = $profile->profile_photo_path;
                $profile->profile_photo_path = MediaStorage::store($request->file('image'), 'users/avatars', (string) $profile->id);
            }

            // Save updated profile
            $profile->save();
            if (isset($oldPhoto)) {
                MediaStorage::delete($oldPhoto);
            }
            $profile->refresh();
        } catch (Exception $exception) {
            return Helper::APIResponse(0, "{$exception->getMessage()}", HTTP_FAILED, ['errors' => $exception->getMessage()]);
        }

        $payload = $request->all();
        $data = compact("payload");
        return Helper::APIResponse(1, "Profile updated successfully", HTTP_SUCCESS, $data);
    }
}
