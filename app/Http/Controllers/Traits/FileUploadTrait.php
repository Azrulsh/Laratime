<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Facades\Image;

trait FileUploadTrait
{
    // This unused helper intentionally accepts images only. Callers must authorize uploads first.
    public function saveFiles(Request $request)
    {
        $rules = [];
        foreach ($request->allFiles() as $key => $file) {
            $rules[$key] = 'required|image|mimes:jpeg,jpg,png,gif|max:10240|dimensions:max_width=8192,max_height=8192';
            $rules[$key.'_max_width'] = 'required_with:'.$key.'_max_height|integer|min:1|max:4096';
            $rules[$key.'_max_height'] = 'required_with:'.$key.'_max_width|integer|min:1|max:4096';
        }
        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        $directory = public_path('uploads');
        foreach ([$directory, $directory.'/thumb'] as $path) {
            if (!is_dir($path) && !@mkdir($path, 0755, true) && !is_dir($path)) {
                throw new \RuntimeException('Unable to create the image upload directory.');
            }
        }
        $result = new Request(
            $request->query->all(), $request->request->all(), $request->attributes->all(),
            $request->cookies->all(), [], $request->server->all(), $request->getContent()
        );
        $result->setUserResolver($request->getUserResolver());
        $result->setRouteResolver($request->getRouteResolver());
        if ($request->hasSession()) {
            $result->setSession($request->getSession());
        }
        $written = [];
        try {
            foreach ($request->allFiles() as $key => $file) {
                $filename = bin2hex(random_bytes(16)).'.png';
                $width = (int) $request->input($key.'_max_width', 4096);
                $height = (int) $request->input($key.'_max_height', 4096);
                $image = Image::make($file)->orientate();
                $image->resize($width, $height, function ($constraint) {
                    $constraint->aspectRatio();
                    $constraint->upsize();
                });
                $written[] = $directory.'/'.$filename;
                $image->save($directory.'/'.$filename, 90, 'png');
                $written[] = $directory.'/thumb/'.$filename;
                $image->fit(50, 50)->save($directory.'/thumb/'.$filename, 90, 'png');
                $image->destroy();
                $result->files->remove($key);
                $result->request->set($key, $filename);
            }
        } catch (\Exception $exception) {
            foreach ($written as $path) {
                if (is_file($path)) {
                    unlink($path);
                }
            }
            throw $exception;
        }

        return $result;
    }
}
