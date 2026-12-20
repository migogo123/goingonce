<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\AuctionController;
use App\Http\Controllers\BidController;
use App\Http\Controllers\EscrowController;

use App\Http\Controllers\RatingController;
use App\Http\Controllers\ReportController;

use App\Http\Controllers\QuestionController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\AuctionManagementController;
use App\Http\Controllers\Admin\ReportManagementController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\WatchlistController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\PasswordResetController;


// Authentication
Route::middleware('guest:web,admin')->group(function () {
    Route::controller(LoginController::class)->group(function () {
        Route::get('/login', 'showLoginForm')->name('login');       //101
        Route::post('/login', 'authenticate');                      //102
    });

    Route::controller(RegisterController::class)->group(function () {
        Route::get('/register', 'showRegistrationForm')->name('register');  //104
        Route::post('/register', 'register');                               //105
    });

    //US16: login with Google
    Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
    //US15: recover the password
    Route::controller(PasswordResetController::class)->group(function () {
        Route::get('/forgot-password', 'showForgotForm')->name('password.request');
        Route::post('/forgot-password', 'sendResetLink')->name('password.email');
        Route::get('/reset-password/{token}', 'showResetForm')->name('password.reset');
        Route::post('/reset-password', 'reset')->name('password.update');
    });
});
Route::middleware('auth:web,admin')->controller(LogoutController::class)->group(function () {
    Route::post('/logout', 'logout')->name('logout');               //103
});

//HomeController
Route::controller(HomeController::class)->group(function (){
    Route::get('/','index')->name('home.index');                           //201
});
//Static pages 
Route::view('/about', 'pages.about')->name('about');            
Route::view('/features', 'pages.features')->name('features');   
Route::view('/faq', 'pages.faq')->name('faq');                  
Route::view('/contacts', 'pages.contacts')->name('contacts');   
Route::view('/terms', 'pages.terms')->name('terms');            

//ProfileController
Route::controller(ProfileController::class)->group(function (){
    Route::get('/users/{user}','show')->name('users.show');               //106
    Route::middleware('auth')->group(function(){
        Route::get('/users/{user}/edit','edit')->name('users.edit');      //107
        Route::put('/users/{user}','update')->name('users.update');        //108
        Route::get('/users/{user}/auctions','auctions')->name('users.auctions'); //208
        Route::get('/users/{user}/bids','bids')->name('users.bids');       //US23
        Route::delete('/users/{user}','destroy')->name('users.destroy');    //115 (US28)
        Route::post('/users/{user}/credit','addCredit')->name('users.credit'); //US22
    });
});

//AuctionController
Route::controller(AuctionController::class)->group(function(){
    Route::middleware('auth:web')->group(function(){
        Route::get('/auctions/create','create')->name('auctions.create'); //203
        Route::post('/auctions','store')->name('auctions.store');         //204
        Route::get('/auctions/{auction}/edit','edit')->name('auctions.edit');      //205
        Route::put('/auctions/{auction}','update')->name('auctions.update');  //206
        Route::delete('/auctions/{auction}','destroy') ->name('auctions.destroy'); //207
    });
    Route::get('/auctions/{auction}','show')->name('auctions.show');   //202
});

//EscrowController
Route::middleware('auth:web')->post('/auctions/{auction}/confirm-receipt', [EscrowController::class, 'confirmReceipt'])
    ->name('auctions.confirmReceipt');



//RatingController (US38)
Route::middleware('auth:web')->post('/auctions/{auction}/ratings', [RatingController::class, 'store'])
    ->name('ratings.store');  //901

//ReportController (US27)
Route::controller(ReportController::class)->middleware('auth:web')->group(function(){
    Route::post('/auctions/{auction}/reports','storeAuction')->name('reports.auction');  //904
    Route::post('/users/{user}/reports','storeUser')->name('reports.user');              //905
});



//BidController
Route::controller(BidController::class)->group(function(){
    Route::middleware('auth')->post('/api/auctions/{auction}/bids','store')->name('api.bid.store');  //301
    Route::get('/api/auctions/{auction}/bids','index')->name('api.bid.index');  //302
});

//QuestionController
Route::controller(QuestionController::class)->middleware('auth')->group(function(){
    Route::post('/api/auctions/{auction}/questions','store')->name('api.question.store');  //902
    Route::put('/api/questions/{question}/answer','answer')->name('api.question.answer');  //903
});

//SearchController
Route::controller(SearchController::class)->group(function(){
    Route::get('/search','index')->name('search');  //401
    Route::get('/api/auctions','api')->name('api.auctions.search');  //402
    Route::get('/categories/{category}', 'category')->name('categories.show');  //403
});

//Administração (M05): todas as rotas passam pelo middleware 'admin'
Route::middleware('admin')->group(function(){
    Route::get('/admin',[DashboardController::class,'index'])->name('admin.dashboard'); //501

    Route::controller(UserManagementController::class)->group(function(){
        Route::get('/admin/users','index')->name('admin.user.index');  //502
        Route::get('/admin/users/create','create')->name('admin.user.create'); //503
        Route::post('/admin/users','store')->name('admin.user.store');  //504
        Route::get('/admin/users/{user}','show')->name('admin.user.show'); //505
        Route::get('/admin/users/{user}/edit','edit')->name('admin.user.edit'); //506
        Route::put('/admin/users/{user}','update')->name('admin.user.update'); //507
        Route::post('/admin/users/{user}/block','block')->name('admin.user.block'); //1001
        Route::delete('/admin/users/{user}/block','unblock')->name('admin.user.unblock'); //1002
        Route::delete('/admin/users/{user}','destroy')->name('admin.user.destroy'); //1003 
    });

    Route::controller(CategoryController::class)->group(function(){
        Route::get('/admin/categories','index')->name('admin.category.index');  //1009
        Route::post('/admin/categories','store')->name('admin.category.store');  //1010
        Route::put('/admin/categories/{category}','update')->name('admin.category.update');  //1011
        Route::delete('/admin/categories/{category}','destroy')->name('admin.category.destroy');  //1012
    });

    Route::controller(AuctionManagementController::class)->group(function(){
        Route::get('/admin/auctions','index')->name('admin.auctions.index');
        Route::patch('/admin/auctions/{auction}/status','updateStatus')->name('admin.auctions.updateStatus');
        Route::post('/admin/auctions/close-expired','closeExpired')->name('admin.auctions.closeExpired');
        Route::post('/admin/auctions/{auction}/stop','stop')->name('admin.auctions.stop');
        Route::delete('/admin/auctions/{auction}','remove')->name('admin.auctions.remove');
    });


    //US55: reports and escrow disputes
    Route::controller(ReportManagementController::class)->group(function(){
        Route::get('/admin/reports','index')->name('admin.reports.index');               //1006
        Route::patch('/admin/reports/{report}','update')->name('admin.reports.update');  //1007
        Route::patch('/admin/escrows/{escrow}','resolveEscrow')->name('admin.escrows.resolve'); //1008
    });

});

//NotificationController
Route::controller(NotificationController::class)->group(function(){
    Route::middleware('auth:web')->group(function(){
        Route::get('/notifications','index')->name('notifications.index');  //701
        Route::get('/api/notifications/unread','countUnread')->name('api.notifications.countUnread'); //702
        Route::patch('/api/notifications/{notification}','markRead')->name('api.notifications.read'); //703
        Route::patch('/api/notifications','markReadAll')->name('api.notifications.readAll'); //704
    });
});

//WatchlistController
Route::controller(WatchlistController::class)->group(function(){
    Route::middleware('auth:web')->group(function(){
        Route::get('/watchlist','index')->name('watchlist.index');  //803
        Route::post('/api/auctions/{auction}/watch','follow')->name('api.auctions.follow'); //804
        Route::delete('/api/auctions/{auction}/watch','unfollow')->name('api.auctions.unfollow'); //805
    });
});
