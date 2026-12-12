<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\DB;
class PublicController { public function __invoke(){ return view('public.home',['schedules'=>DB::table('schedules')->join('submissions','submissions.id','=','schedules.submission_id')->where('submissions.approval_status','approved')->where('schedules.is_published',true)->whereDate('schedules.date','>=',now()->toDateString())->orderBy('schedules.date')->orderBy('schedules.time')->select('schedules.date','schedules.time','schedules.location','submissions.course_name','submissions.study_program')->get()]); } }
