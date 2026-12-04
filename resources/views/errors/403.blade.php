@extends('layouts.error')

@section('title', 'Forbidden — ' . config('app.name'))
@section('heading', 'Forbidden')
@section('message', 'You do not have permission to view this page.')