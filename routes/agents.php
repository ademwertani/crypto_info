<?php

use App\Http\Controllers\AgentController;
use App\Http\Controllers\McpController;
use Illuminate\Support\Facades\Route;

// For AI agents and crawlers. Outside the "web" group (see bootstrap/app.php):
// no session, no cookie, and no CSRF token to send to /mcp.

Route::get('/robots.txt', [AgentController::class, 'robots'])->name('agents.robots');
Route::get('/llms.txt', [AgentController::class, 'llms'])->name('agents.llms');
Route::get('/index.md', [AgentController::class, 'home'])->name('agents.home');
Route::get('/.well-known/mcp/server-card.json', [AgentController::class, 'serverCard'])->name('agents.server-card');
Route::get('/.well-known/ai-catalog.json', [AgentController::class, 'catalog'])->name('agents.catalog');

Route::post('/mcp', McpController::class)->middleware('throttle:60,1,mcp')->name('mcp');
