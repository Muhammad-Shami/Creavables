@extends('layouts.admin-auth')
@section('content')
<main class="auth-section admin-login-bg"><div class="auth-card"><span class="eyebrow">CRAVEABLES ADMIN</span><h1>Admin Login</h1><p>Sign in to manage the dessert shop.</p><form class="needs-validation" novalidate><label class="form-label">Email</label><input type="email" class="form-control mb-3" required placeholder="Admin email"><label class="form-label">Password</label><input type="password" class="form-control mb-3" required placeholder="Password"><button class="btn btn-primary-custom w-100">Login</button></form><a class="text-link d-inline-block mt-3" href="{{ route('home') }}">Back to website</a><small class="d-block text-muted mt-3">Admin authentication is not implemented in this foundation.</small></div></main>
@endsection
