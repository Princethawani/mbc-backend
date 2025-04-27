<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use React\Http\Io\Transaction;
use Illuminate\Support\Facades\Route;

class TransactionController extends Controller
{
    /**
     * Display a listing of transactions.
     */
    public function index()
    {
        $transactions = Transaction::all();
        return view('transactions.index', compact('transactions'));
    }
    
}
