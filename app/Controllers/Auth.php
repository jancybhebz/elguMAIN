<?php

namespace App\Controllers;

class Auth extends BaseController
{
    public function index()
    {
        if ($this->session->get('isLoggedIn') === true) {
            return redirect()->to(base_url($this->homeForRole()));
        }

        if (! $this->request->is('post')) {
            return view('pages/commons/login', array_merge($this->data, ['title' => 'Sign in']));
        }

        if (! $this->validate([
            'inputEmail'    => 'required|valid_email|max_length[255]',
            'inputPassword' => 'required|max_length[4096]',
        ])) {
            $this->session->setFlashdata('notif_error', 'Enter a valid email and password.');

            return redirect()->to(base_url('login'))->withInput();
        }

        $email    = trim((string) $this->request->getPost('inputEmail'));
        $password = (string) $this->request->getPost('inputPassword');
        $user     = $this->ApplicationModel->getUser(username: $email);

        if ($user === null || ! password_verify($password, $user['password'])) {
            $this->session->setFlashdata('notif_error', 'Your email or password is incorrect.');

            return redirect()->to(base_url('login'))->withInput();
        }

        $this->session->regenerate(true);
        $this->session->set([
            'userID'      => (int) $user['userID'],
            'username'    => $user['username'],
            'role'        => (int) $user['role'],
            'isLoggedIn'  => true,
        ]);

        return redirect()->to(base_url($this->homeForRole()));
    }

    public function logout()
    {
        $this->session->destroy();

        return redirect()->to(base_url('login'));
    }

    public function forbiddenPage()
    {
        return $this->response->setStatusCode(403)->setBody(view('pages/commons/forbidden', array_merge($this->data, [
            'title' => 'Forbidden',
        ])));
    }

    private function homeForRole(): string
    {
        return 'dashboard';
    }
}
