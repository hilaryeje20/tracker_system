<?php

namespace App\Controllers;

use App\Models\UserModel;

class LoginController extends BaseController
{
    public function index()
    {
        return view('login_view'); // your login view
    }

    public function authenticate()
    {
        $session = session();
        $model = new UserModel();

        // The form field is named 'employee_no', but it can now contain an email too
        $identifier = $this->request->getPost('employee_no');
        $password = $this->request->getPost('passkey');

        // 🟢 JAVA TRANSLATION: Check if input is an Email or Employee Number
        if (strpos($identifier, '@') !== false) {
            $user = $model->where('email_address', $identifier)->first();
        } else {
            $user = $model->where('employee_no', $identifier)->first();
        }

        // If user does not exist
        if (!$user) {
            return redirect()->to('/login?error=usernotfound');
        }

        // If password is incorrect
        if (!password_verify($password, $user['passkey'])) {
            return redirect()->to('/login?error=badcredentials');
        }

        // ✅ If credentials are correct, build the session
        $sessionData = [
            'user_id'     => $user['id'],
            'employee_no' => $user['employee_no'],
            'first_name'  => $user['first_name'],
            'office_id'   => $user['office_id'],
            'isLoggedIn'  => true
        ];
        $session->set($sessionData);

        return redirect()->to('/dashboard');
    }

    public function logout()
    {
        session()->destroy();

        // 🟢 UI UPDATE: Send them to the clean logout flag to trigger the Logout modal
        return redirect()->to('/login?logout');
    }
}
