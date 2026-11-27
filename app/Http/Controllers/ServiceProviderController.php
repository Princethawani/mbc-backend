<?php


namespace App\Http\Controllers;

use App\Helpers\Helper;
use Exception;
use App\Models\ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ServiceProviderController extends Controller
{
    public function index(Request $request) {
        $validationRules = [
            'longitude'  => 'required',
            'latitude'  => 'required',
            'country_code'=> 'required',
        ];

        $validator = Validator::make($request->all(), $validationRules);

        if($validator->fails()) {
            $validation_error = Helper::FirstValidationError($validator->errors()->toArray());
            return Helper::APIResponse(0, "{$validation_error}",HTTP_UNPROCESSABLE, ['errors'=> $validator->errors()]);
        }

        try {
            $broadcastChannels = ServiceProvider::where("status", ACTIVE)->get()
                ->makeHidden(["id", "created_by", "created_at", "updated_at"]);
        }
        catch (Exception $exception) {
            $data = ["error"=> $exception->getMessage(), "payload"=> $request->all()];
            return Helper::APIResponse(0, $exception->getMessage(), HTTP_FAILED, $data);
        }

        $data = compact("broadcastChannels");
        if($request->is("*api*")) {
            return Helper::APIResponse(1, "Channels retrieved", HTTP_OK, $data);
        }
    }
}
