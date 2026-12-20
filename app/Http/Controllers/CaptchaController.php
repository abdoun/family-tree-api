<?php

namespace App\Http\Controllers;

use App\Services\CaptchaService;
use Illuminate\Http\JsonResponse;

class CaptchaController extends Controller
{
    /**
     * Issue a new security-check challenge.
     */
    public function show(CaptchaService $captcha): JsonResponse
    {
        $challenge = $captcha->generate();

        return response()->json([
            'id' => $challenge['id'],
            'image' => $challenge['image'],
        ]);
    }
}
