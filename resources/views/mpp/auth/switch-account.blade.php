@extends('mpp.layouts.guest')
@section('title', 'MPP access unavailable')
@section('content')
<h2>MPP access unavailable</h2>
<p class="mpp-intro">You are signed in as {{ auth()->user()->name }}. The applications share a sign-in session. Switch accounts or contact HROD to request MPP access.</p>
<form method="POST" action="{{ route('mpp.logout') }}">@csrf<button class="kanmo-btn-primary w-full">Sign out and switch account</button></form>
<a href="{{ route('home') }}" class="mpp-back">← Application Portal</a>
@endsection
