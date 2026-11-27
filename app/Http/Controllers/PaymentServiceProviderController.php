<?php


namespace App\Http\Controllers;

use Exception;
use App\Helpers\Helper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentServiceProviderController extends Controller
{
    public function callback(Request $request) {
        $validationRules = [
            'provider'  => 'required',
            'merchant'  => 'required',
        ];

        $validator = Validator::make([
            'provider', $request->provider,
            'merchant', $request->merchant
        ], $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }
    }
}
