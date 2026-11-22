<?php

require_once __DIR__ . '/_base.php';

class ApiAuth extends ApiBase
{
	protected const BASE = '/auth';

	#[Route('/session', method: 'GET', is_public: true)]
	public function getAuthSession() {}

	#[Route('/register', method: 'POST', is_public: true)]
	public function register(
		#[DataContract([
			'login' => ['text', 1, 100],
			'email' => ['email'],
			'password' => ['password', 8],
		])]
		array $body
	) {}

	#[Route('/login', method: 'POST', is_public: true)]
	public function login() {}

	#[Route('/logout', method: 'POST', is_public: true)]
	public function logout() {}
}
