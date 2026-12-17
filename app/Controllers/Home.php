<?php

namespace App\Controllers;

class Home extends BaseController
{
    public function index(): string
    {
        return view('welcome_message1');
    }

    public function addUser(): string
    {
        return view('welcome_message1');
    }
}
