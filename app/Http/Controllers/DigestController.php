<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\View\View;

class DigestController extends Controller
{
    /** One-click unsubscribe from the email (S3-39 FR-4). The signed URL replaces the login. */
    public function unsubscribe(User $user): View
    {
        $user->forceFill(['weekly_digest' => false])->save();

        return view('digest.unsubscribed');
    }
}
