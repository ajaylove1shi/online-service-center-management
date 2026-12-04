<?php
namespace App\Http\Controllers;

use App\Models\{Attendance, User};
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function index(Request $r)
    {
        $date = $r->input('date', now()->toDateString());
        $users = User::where('is_active', 1)->orderBy('name')->get();
        $marks = Attendance::where('date', $date)->get()->keyBy('user_id');
        $month = Attendance::whereBetween('date', [date('Y-m-01', strtotime($date)), date('Y-m-t', strtotime($date))])->get()->groupBy('user_id');
        return view('attendance.index', compact('date', 'users', 'marks', 'month'));
    }

    public function save(Request $r)
    {
        $r->validate(['date' => 'required|date', 'status' => 'required|array']);
        foreach ($r->status as $uid => $st) {
            Attendance::updateOrCreate(['user_id' => $uid, 'date' => $r->date], ['status' => $st, 'note' => $r->input("note.$uid")]);
        }
        return back()->with('ok', 'Attendance saved.');
    }
}
