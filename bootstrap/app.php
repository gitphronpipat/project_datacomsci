<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ไว้วางใจ Reverse Proxy (Cloudflare / Nginx / Load Balancer)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: เมื่อผู้ใช้เรียกเว็บผ่าน HTTPS (เช่น Cloudflare Tunnel)
        | • การทำงาน: อนุญาตให้อ่าน Header X-Forwarded-Proto เพื่อให้ตรวจจับ HTTPS ได้ถูกต้อง
        | • ทำงานต่อ: ส่งข้อมูล Request ที่เป็น HTTPS สมบูรณ์ไปยัง Route และ Controller
        */
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'wopi/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        /*
        |--------------------------------------------------------------------------
        | บล็อก: ดักจับข้อผิดพลาด CSRF Token / เซสชันหมดอายุ (HTTP 419)
        |--------------------------------------------------------------------------
        | • ทำงานก่อน: เมื่อผู้ใช้ส่งฟอร์ม (เช่น เข้าสู่ระบบ) แต่โทเค็นความปลอดภัยหมดอายุ
        | • การทำงาน: ป้องกันไม่ให้ขึ้นหน้าจอขาว "419 PAGE EXPIRED" โดยดีดกลับหน้าเดิมอัตโนมัติ
        | • ทำงานต่อ: ส่ง Session แจ้งเตือนไปยัง theme.notify (iziToast) แสดงข้อความเตือนสวยงาม
        */
        $exceptions->render(function (\Illuminate\Session\TokenMismatchException $e, \Illuminate\Http\Request $request) {
            // กรณีเป็นคำขอแบบ AJAX / JSON
            if ($request->expectsJson()) {
                return response()->json([
                    'result'  => 'warning',
                    'message' => 'เซสชันหมดอายุ กรุณารีเฟรชและทำรายการใหม่อีกครั้ง'
                ], 419);
            }

            // หา URL หน้าเดิมที่ส่งมา หากไม่มีให้เลือกระหว่าง Admin Login หรือ User Login
            $referer = $request->headers->get('referer');
            $fallback = $request->is('pc-csmju/admin*') ? route('admin.login') : route('login');
            $targetUrl = !empty($referer) ? $referer : $fallback;

            return redirect()->to($targetUrl)
                ->with('result', 'warning')
                ->with('message', 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่อีกครั้ง');
        });
    })->create();
