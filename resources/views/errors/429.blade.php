@extends('errors::minimal')
@section('code', '429')
@section('message', __('Too many requests in a short time. Wait a moment before trying again.'))
