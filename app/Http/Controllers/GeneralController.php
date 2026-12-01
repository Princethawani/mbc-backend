<?php

namespace App\Http\Controllers;

use App\Models\AppInstallation;
use Exception;
use App\Helpers\Helper;
use App\Models\District;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Validator;

class GeneralController extends Controller
{
    /**
     * POST /api/register-app-installation (public; the app calls it on launch).
     *
     * One row per device, matched on serial + platform + brand + model. Each call
     * refreshes the versions and last_seen_at and bumps open_count. When the call
     * carries a valid Sanctum token, the device is linked to that user.
     */
    public function registerAppInstallationAPI(Request $request) {
        $validator = Validator::make($request->all(), [
            'serial'        => 'required|string|max:255',
            'platform'      => 'required|string|max:255',
            'model'         => 'required|string|max:255',
            'brand'         => 'required|string|max:255',
            'app_version'   => 'required|string|max:255',
            'os_version'    => 'required|string|max:255',
        ]);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "Invalid data, {$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        // Fit the column sizes (a longer value would make MySQL reject the row).
        $device = [
            'serial_code' => self::fit($request->serial, 50),
            'platform'    => self::fit($request->platform, 100),
            'brand'       => self::fit($request->brand, 30),
            'model'       => self::fit($request->model, 50),
        ];
        $appVersion = self::fit($request->app_version, 20);
        $osVersion  = self::fit($request->os_version, 20);
        $userId     = optional(auth('sanctum')->user())->id;

        // Serialise calls for the same device so two at once can't create two rows.
        $lock = 'app_installation:' . md5(implode('|', $device));

        try {
            DB::select('SELECT GET_LOCK(?, 5)', [$lock]);
            try {
                $installation = AppInstallation::where($device)->first();

                if (empty($installation)) {
                    $installation = AppInstallation::create($device + [
                        'app_version'       => $appVersion,
                        'os_version'        => $osVersion,
                        'first_app_version' => $appVersion,
                        'open_count'        => 1,
                        'last_seen_at'      => now(),
                        'user_id'           => $userId,
                    ]);
                } else {
                    $changes = [
                        'app_version'  => $appVersion,
                        'os_version'   => $osVersion,
                        'last_seen_at' => now(),
                    ];
                    if ($userId) {
                        $changes['user_id'] = $userId; // keep the last known owner when signed out
                    }
                    $installation->increment('open_count', 1, $changes);
                }
            } finally {
                DB::select('SELECT RELEASE_LOCK(?)', [$lock]);
            }
        }
        catch (Exception $exception) {
            Log::error('register-app-installation failed', ['error' => $exception->getMessage()]);
            return Helper::APIResponse(0, "Failed to register app installation, please try again later.", HTTP_FAILED);
        }

        // "payload" kept for app versions that read it.
        return Helper::APIResponse(1, "App installation Registered successfully", [
            'installation_id' => $installation->id,
            'payload'         => $request->only(['serial', 'platform', 'model', 'brand', 'app_version', 'os_version']),
        ]);
    }

    /** Trim and cut a string to a column's length. */
    private static function fit($value, int $length): string
    {
        return mb_substr(trim((string) $value), 0, $length);
    }


    public function districtsAPI(Request $request) {
        $districts = District::all()->toArray();
        return Helper::APIResponse(1, "Districts Retrieved", $districts);
    }

    public function aboutDataAPI(Request $request) {
        $getting_started_message = "Alert button that  alerts your  emergency contacts to your precise location when you need assistance";
        $about_platform = "Alert button that  alerts your  emergency contacts to your precise location when you need assistance";
        $contact_information = [
            'emails'=>'info@alonda.mw, support@alonda.mw',
            'phones'=>'+265999228264, +265888313788'
        ];

        $host_organization = "iMoSyS";
        $sponsor_label = "Powered by iMoSyS";
        $terms_and_conditions = "we are not bearable of any consequences caused by using our platform";
        $disclaimer = "we are not bearable of any consequences caused by using our platform";

        $data = compact(
            'getting_started_message', 'about_platform', 'contact_information',
            'host_organization', 'sponsor_label', 'terms_and_conditions', 'disclaimer'
        );

        return Helper::APIResponse(1, 'Platform info retrieved', $data);
    }

    /**
     * GET /api/available-countries
     * Countries users can pick at sign-up / in the Google country gate.
     * Edit config/countries.php to change the list.
     */
    public function activeCountries(Request $request) {
        return Helper::APIResponse(1, 'Available countries retrieved', HTTP_OK, config('countries.active', []));
    }
}
