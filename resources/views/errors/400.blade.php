@extends('layouts.error')

@section('title', 'Bad Request — ' . config('app.name'))
@section('heading', 'Bad Request')
@section('message', 'The request is invalid. Check the address and try again.')
