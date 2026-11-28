<?php

namespace App\Http\Middleware;

use Closure;
use App\Http\Middleware\Concerns\RefusesOtherRole;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Auth;

class TraineeMiddleWare
{
    use RefusesOtherRole;

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if(!empty(Auth::check())){

            if(Auth::user()->user_type == 2){
                return $next ($request);
            } 
            else{
                return $this->refuse($request, 2);
            }          
        }
        else{

            Auth::logout();
            return redirect('');
        }
    }
}
