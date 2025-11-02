<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../Model/User.php';

class ProfileController extends BaseController {
    protected function ensureLogged() {
        if (empty($_SESSION['user_id'])) { header('Location: /consultoriodb/?r=login'); exit; }
    }

    public function show() {
        $this->ensureLogged();
        $uid = $_SESSION['user_id'] ?? null;
        if (!$uid) { header('Location: /consultoriodb/?r=login'); exit; }
        $user = User::find($uid);
        $this->render('profile', ['user' => $user]);
    }
}
