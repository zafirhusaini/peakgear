<?php

namespace App\Controllers;

class Account extends Site
{
    public function form($mode)
    {
        $item = $this->request->getGet('item');
        if ($mode === 'login' && is_string($item) && ctype_digit($item)) {
            session()->set('pending_item', (int) $item);
            $quantity = filter_var($this->request->getGet('quantity'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 999999999]]);
            session()->setFlashdata('requested_quantity', $quantity ?: 1);

        }
        return $this->page(ucfirst($mode), $mode);
    }
    private function registrationErrors(array $errors)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $errors, 'csrfName' => csrf_token(), 'csrfHash' => csrf_hash(),
            ]);
        }

        $values = array_filter($this->request->getPost(['fullname', 'email', 'phone', 'emergency']), 'is_string');
        return $this->page('Register', 'register', compact('errors', 'values'));
    }

    public function register()
    {
        $rules = ['fullname' => 'required|min_length[2]|max_length[100]', 'email' => 'required|valid_email|max_length[191]',
            'password' => 'required|min_length[8]|max_length[72]', 'confirm' => 'matches[password]'];
        foreach (['phone','emergency'] as $field) {
            $rules[$field] = 'required|regex_match[/^[+0-9 ()-]{7,20}$/]';
        }
        if (!$this->validateData($this->request->getPost(), $rules)) {
            return $this->registrationErrors($this->validator->getErrors());
        }
        $p = $this->request->getPost();
        if (mb_strlen(trim($this->request->getPost('fullname'))) < 2) {
            return $this->registrationErrors(['fullname' => 'Enter a name of at least two characters.']);
        }
        $email = strtolower(trim($p['email']));
        if (str_ends_with($email, '@adminpeakgear.com')) {
            return $this->registrationErrors(['email' => 'This domain is reserved for management.']);
        }
        $users = model(\App\Models\UserModel::class);
        if ($users->byEmail($email)) {
            return $this->registrationErrors(['email' => 'This email is already registered.']);
        }
        try {
            $users->insert(['name' => trim($p['fullname']),'email' => $email,'phone' => $p['phone'],'emergency_contact' => $p['emergency'],'password' => password_hash($p['password'], PASSWORD_DEFAULT),'role' => 'hiker']);
        } catch (\Throwable $e) {
            return $this->registrationErrors(['form' => 'Registration failed. Check the details and try again.']);
        }
        if ($this->request->isAJAX()) {
            session()->setFlashdata('notice', 'Account created. Sign in to continue.');
            return $this->response->setJSON(['redirect' => base_url('login')]);
        }
        return $this->done('/login', 'Account created. Sign in to continue.');
    }
    public function login()
    {
        if (!$this->validateData($this->request->getPost(), ['email' => 'required|valid_email','password' => 'required'])) {
            return $this->invalid('/login');
        }
        $user = model(\App\Models\UserModel::class)->byEmail($this->request->getPost('email'));
        if (!$user || !password_verify($this->request->getPost('password'), $user['password'])) {
            return $this->done('/login', 'Email or password is incorrect.');
        }
        session()->regenerate(true);
        session()->set(['uid' => $user['id'],'role' => $user['role'],'name' => $user['name'],'cart' => []]);
        $next = session('pending_item');
        session()->remove('pending_item');
        session()->keepFlashdata('requested_quantity');
        return redirect()->to(base_url($user['role'] === 'admin' ? 'management' : ($next ? 'equipment/'.(int)$next : '')));
    }
    public function logout()
    {
        session()->destroy();
        return redirect()->to(base_url());
    }
}
