@extends('layouts.error')

@section('title', 'Too Many Requests — ' . config('app.name'))
@section('heading', 'Too Many Requests')
@section('message', 'Too many requests. Please wait and try again.')