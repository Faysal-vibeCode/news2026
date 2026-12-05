@extends('layouts.error')

@section('title', __('interface.errors.500.title') . ' ? ' . config('app.name'))
@section('heading', __('interface.errors.500.title'))
@section('message', __('interface.errors.500.message'))
