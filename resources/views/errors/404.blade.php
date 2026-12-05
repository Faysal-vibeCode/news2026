@extends('layouts.error')

@section('title', __('interface.errors.404.title') . ' ? ' . config('app.name'))
@section('heading', __('interface.errors.404.title'))
@section('message', __('interface.errors.404.message'))
