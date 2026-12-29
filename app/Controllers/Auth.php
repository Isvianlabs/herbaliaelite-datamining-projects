<?php

namespace App\Controllers;

use App\Models\UserModel;

class Auth extends BaseController
{
    public function index()
    {
        $role = session()->get('role');
        if ($role === 'admin' || $role === 'member') {
            return redirect()->to($role === 'admin' ? '/admin/dashboard' : '/member/dashboard');
        }

        return view('auth/login');
    }

    public function attempt()
    {
        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $user = (new UserModel())->where('email', strtolower(trim((string) $this->request->getPost('email'))))
            ->where('is_active', 1)->first();

        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi tidak sesuai.');
        }

        session()->regenerate(true);
        session()->set([
            'user_id' => (int) $user['id'],
            'name'    => $user['name'],
            'email'   => $user['email'],
            'role'    => $user['role'],
        ]);

        return redirect()->to($user['role'] === 'admin' ? '/admin/dashboard' : '/member/dashboard');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login');
    }
}
