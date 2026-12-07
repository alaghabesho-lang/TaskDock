@extends('layouts.dashboard')
@section('page-title', 'Create User')

@section('content')
<div class="">
    <div class="adminForm">
        <h2>Create New User</h2>
        <h3>Add a user account to the TaskDock workspace</h3>
        <form action="{{ route('adminspace.store') }}" method="post">
            @csrf
    
            <div class="form-group">
                <x-input-label for="name" :value="__('Name')" class="form-label" />
    
                <x-text-input
                    id="name"
                    class="form-input"
                    type="text"
                    name="name"
                    :value="old('name')"
                    required
                    autofocus
                    autocomplete="name"
                />
    
                <x-input-error
                    :messages="$errors->get('name')"
                    class="form-error"
                />
            </div>
    
            <div class="form-group">
                <x-input-label for="email" :value="__('Email')" class="form-label" />
    
                <x-text-input
                    id="email"
                    class="form-input"
                    type="email"
                    name="email"
                    :value="old('email')"
                    required
                    autocomplete="username"
                />
    
                <x-input-error
                    :messages="$errors->get('email')"
                    class="form-error"
                />
            </div>
    
            <div class="form-group">
                <x-input-label for="password" :value="__('Password')" class="form-label" />
    
                <x-text-input
                    id="password"
                    class="form-input"
                    type="password"
                    name="password"
                    required
                    autocomplete="new-password"
                />
    
                <x-input-error
                    :messages="$errors->get('password')"
                    class="form-error"
                />
            </div>
    
            <div class="form-group">
                <x-input-label
                    for="password_confirmation"
                    :value="__('Confirm Password')"
                    class="form-label"
                />
    
                <x-text-input
                    id="password_confirmation"
                    class="form-input"
                    type="password"
                    name="password_confirmation"
                    required
                    autocomplete="new-password"
                />
    
                <x-input-error
                    :messages="$errors->get('password_confirmation')"
                    class="form-error"
                />
            </div>

            <div class="form-group">
                <x-input-label for="role" :value="__('Role')" class="form-label" />

                <select
                    id="role"
                    name="role"
                    class="form-input"
                >
                    <option value="admin" {{ old('role', 'admin') === 'admin' ? 'selected' : '' }}>
                        admin
                    </option>

                    <option value="user" {{ old('role') === 'user' ? 'selected' : '' }}>
                        user
                    </option>
                </select>

                <x-input-error
                    :messages="$errors->get('role')"
                    class="form-error"
                />
            </div>
    
            <div class="form-actions">
                <button type="submit" class="register-button">Create User</button>
            </div>
    
        
        </form>
    </div>
</div>
@endsection