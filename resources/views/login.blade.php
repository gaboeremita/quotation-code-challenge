@extends('layouts.app')

@section('content')
	<div class="min-h-screen flex items-center justify-center bg-gray-100">
		<div
			x-data="loginForm()"
			class="w-full max-w-md bg-white p-8 rounded-lg shadow"
		>
			<h1 class="text-2xl font-semibold mb-6">Login</h1>

			<form @submit.prevent="submit" class="space-y-4">
				<div>
					<label class="block text-sm font-medium mb-1">Email</label>
					<input
						type="email"
						x-model="email"
						class="w-full border rounded px-3 py-2"
						required
					>
				</div>

				<div>
					<label class="block text-sm font-medium mb-1">Password</label>
					<input
						type="password"
						x-model="password"
						class="w-full border rounded px-3 py-2"
						required
					>
				</div>

				<template x-if="error">
					<p class="text-red-600 text-sm" x-text="error"></p>
				</template>

				<button
					type="submit"
					:disabled="loading"
					class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 disabled:opacity-50"
				>
					<span x-text="loading ? 'Logging in...' : 'Login'"></span>
				</button>
			</form>
		</div>
	</div>

	<script>
        function loginForm() {
            return {
                email: '',
                password: '',
                error: null,
                loading: false,

                async submit() {
                    this.loading = true;
                    this.error = null;

                    try {
                        const response = await fetch('/api/login', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify({
                                email: this.email,
                                password: this.password,
                            }),
                        });

                        const result = await response.json();

                        if (!response.ok) {
                            this.error = result.message || 'Login failed';
                            return;
                        }

                        sessionStorage.setItem('token', result.data.token);
                        window.location.href = '/';
                    } catch (err) {
                        this.error = 'Network error. Please try again.';
                    } finally {
                        this.loading = false;
                    }
                },
            };
        }
	</script>
@endsection