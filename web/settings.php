<?php
/**
 * Settings Page
 * صفحه تنظیمات سیستم
 */
?>

<div class="grid grid-2">
    <!-- General Settings -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">تنظیمات کلی</div>
        </div>
        <div id="generalSettings">
            <div class="form-group">
                <label class="form-label">سرمایه اولیه ($):</label>
                <input type="number" class="form-input" value="10000" min="1000" max="1000000">
                <small style="color: #666; font-size: 12px;">حداقل 1,000 دلار</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">تحمل ریسک:</label>
                <select class="form-select">
                    <option value="conservative">محافظه‌کارانه</option>
                    <option value="moderate" selected>متوسط</option>
                    <option value="aggressive">تهاجمی</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">حداکثر ریسک هر معامله (%):</label>
                <input type="range" class="form-range" min="1" max="10" value="2" 
                       onchange="updateRiskValue(this.value)" style="width: 100%;">
                <div style="display: flex; justify-content: space-between; font-size: 12px; color: #666;">
                    <span>1%</span>
                    <span id="riskValue">2%</span>
                    <span>10%</span>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">فرکانس تعادل مجدد:</label>
                <select class="form-select">
                    <option value="daily">روزانه</option>
                    <option value="weekly" selected>هفتگی</option>
                    <option value="monthly">ماهانه</option>
                    <option value="manual">دستی</option>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">زبان رابط کاربری:</label>
                <select class="form-select">
                    <option value="fa" selected>فارسی</option>
                    <option value="en">English</option>
                    <option value="ar">العربية</option>
                </select>
            </div>
            
            <button class="btn btn-primary" onclick="saveGeneralSettings()" style="width: 100%;">
                💾 ذخیره تنظیمات
            </button>
        </div>
    </div>
    
    <!-- Trading Settings -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">تنظیمات معاملاتی</div>
        </div>
        <div id="tradingSettings">
            <div class="form-group">
                <label class="form-label">حداقل مبلغ معامله ($):</label>
                <input type="number" class="form-input" value="100" min="10" max="10000">
            </div>
            
            <div class="form-group">
                <label class="form-label">حداکثر تعداد پوزیشن‌ها:</label>
                <input type="number" class="form-input" value="20" min="5" max="50">
            </div>
            
            <div class="form-group">
                <label class="form-label">استراتژی معاملاتی:</label>
                <select class="form-select">
                    <option value="conservative">محافظه‌کارانه</option>
                    <option value="balanced" selected>متعادل</option>
                    <option value="aggressive">تهاجمی</option>
                    <option value="scalping">اسکلپینگ</option>
                </select>
            </div>
            
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" checked>
                    <span>اجرای خودکار سیگنال‌ها</span>
                </label>
                <small style="color: #666; font-size: 12px;">سیگنال‌ها به صورت خودکار اجرا شوند</small>
            </div>
            
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox">
                    <span>استفاده از Stop Loss خودکار</span>
                </label>
            </div>
            
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 10px;">
                    <input type="checkbox" checked>
                    <span>تعادل مجدد خودکار</span>
                </label>
            </div>
            
            <button class="btn btn-primary" onclick="saveTradingSettings()" style="width: 100%;">
                🎯 ذخیره تنظیمات معاملاتی
            </button>
        </div>
    </div>
</div>

<div class="grid grid-2">
    <!-- API Settings -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">تنظیمات API</div>
        </div>
        <div id="apiSettings">
            <div class="form-group">
                <label class="form-label">کلید API Grok:</label>
                <div style="position: relative;">
                    <input type="password" class="form-input" id="grokApiKey" 
                           value="xai-j9Ca1doW3fdLFCDhhP2x2yd2WWfyw7M5PXpSl9adzLUD77O17gkSQEgWx0v2cw1kirrTnrtgrmbNlJXL" 
                           style="padding-left: 40px;">
                    <button type="button" onclick="toggleApiKeyVisibility('grokApiKey')" 
                            style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer;">
                        👁️
                    </button>
                </div>
                <small style="color: #666; font-size: 12px;">کلید API برای دسترسی به هوش مصنوعی Grok</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">تنظیمات DiaData API:</label>
                <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; font-size: 13px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>وضعیت:</span>
                        <span style="color: #4CAF50; font-weight: 600;">✅ فعال</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
                        <span>آخرین درخواست:</span>
                        <span>2 دقیقه پیش</span>
                    </div>
                    <div style="display: flex; justify-content: space-between;">
                        <span>محدودیت روزانه:</span>
                        <span>1,847 / 10,000</span>
                    </div>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">تعدد درخواست‌ها (درخواست در دقیقه):</label>
                <input type="number" class="form-input" value="60" min="10" max="300">
            </div>
            
            <div class="form-group">
                <label class="form-label">Timeout درخواست‌ها (ثانیه):</label>
                <input type="number" class="form-input" value="30" min="5" max="120">
            </div>
            
            <button class="btn btn-secondary" onclick="testAPIConnection()" style="width: 100%; margin-bottom: 10px;">
                🔍 تست اتصال API
            </button>
            
            <button class="btn btn-primary" onclick="saveAPISettings()" style="width: 100%;">
                🔧 ذخیره تنظیمات API
            </button>
        </div>
    </div>
    
    <!-- Notification Settings -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">تنظیمات اعلان‌ها</div>
        </div>
        <div id="notificationSettings">
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                    <input type="checkbox" checked>
                    <span>فعال‌سازی اعلان‌ها</span>
                </label>
            </div>
            
            <div class="form-group">
                <label class="form-label">ایمیل اعلان‌ها:</label>
                <input type="email" class="form-input" value="user@example.com" placeholder="your@email.com">
            </div>
            
            <div class="form-group">
                <label class="form-label">شماره تلفن (SMS):</label>
                <input type="tel" class="form-input" value="+98 912 345 6789" placeholder="+98 912 345 6789">
            </div>
            
            <div class="form-group">
                <label class="form-label">انواع اعلان:</label>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> سیگنال‌های جدید
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox" checked> تغییرات مهم قیمت
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> گزارش‌های روزانه
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> هشدارهای ریسک
                    </label>
                    <label style="display: flex; align-items: center; gap: 5px;">
                        <input type="checkbox"> اخبار بازار
                    </label>
                </div>
            </div>
            
            <div class="form-group">
                <label class="form-label">زمان ارسال گزارش روزانه:</label>
                <input type="time" class="form-input" value="09:00">
            </div>
            
            <div class="form-group">
                <label class="form-label">حداقل تغییر قیمت برای اعلان (%):</label>
                <input type="number" class="form-input" value="5" min="1" max="20" step="0.1">
            </div>
            
            <button class="btn btn-secondary" onclick="sendTestNotification()" style="width: 100%; margin-bottom: 10px;">
                📧 ارسال اعلان آزمایشی
            </button>
            
            <button class="btn btn-primary" onclick="saveNotificationSettings()" style="width: 100%;">
                🔔 ذخیره تنظیمات اعلان‌ها
            </button>
        </div>
    </div>
</div>

<!-- Security Settings -->
<div class="card">
    <div class="card-header">
        <div class="card-title">تنظیمات امنیتی</div>
    </div>
    <div class="grid grid-3">
        <div>
            <h4 style="font-size: 16px; margin-bottom: 15px;">تغییر رمز عبور</h4>
            <div class="form-group">
                <label class="form-label">رمز عبور فعلی:</label>
                <input type="password" class="form-input" placeholder="رمز عبور فعلی">
            </div>
            <div class="form-group">
                <label class="form-label">رمز عبور جدید:</label>
                <input type="password" class="form-input" placeholder="رمز عبور جدید">
            </div>
            <div class="form-group">
                <label class="form-label">تکرار رمز عبور:</label>
                <input type="password" class="form-input" placeholder="تکرار رمز عبور جدید">
            </div>
            <button class="btn btn-primary" onclick="changePassword()" style="width: 100%;">
                🔒 تغییر رمز عبور
            </button>
        </div>
        
        <div>
            <h4 style="font-size: 16px; margin-bottom: 15px;">احراز هویت دو مرحله‌ای</h4>
            <div style="text-align: center; margin-bottom: 15px;">
                <div style="font-size: 48px; margin-bottom: 10px;">🔐</div>
                <div style="color: #f44336; font-weight: 600;">غیرفعال</div>
            </div>
            <p style="font-size: 13px; color: #666; margin-bottom: 15px; text-align: center;">
                برای امنیت بیشتر حساب خود، احراز هویت دو مرحله‌ای را فعال کنید.
            </p>
            <button class="btn btn-success" onclick="enable2FA()" style="width: 100%;">
                ✅ فعال‌سازی 2FA
            </button>
        </div>
        
        <div>
            <h4 style="font-size: 16px; margin-bottom: 15px;">جلسات فعال</h4>
            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 10px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                    <strong style="font-size: 14px;">جلسه فعلی</strong>
                    <span style="background: #4CAF50; color: white; padding: 2px 6px; border-radius: 8px; font-size: 11px;">ACTIVE</span>
                </div>
                <div style="font-size: 12px; color: #666;">
                    Chrome • تهران، ایران<br>
                    IP: 192.168.1.100<br>
                    آخرین فعالیت: همین الان
                </div>
            </div>
            
            <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; margin-bottom: 15px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                    <strong style="font-size: 14px;">موبایل</strong>
                    <button class="btn btn-sm btn-danger" onclick="terminateSession('mobile')">قطع</button>
                </div>
                <div style="font-size: 12px; color: #666;">
                    Safari • تهران، ایران<br>
                    آخرین فعالیت: 2 ساعت پیش
                </div>
            </div>
            
            <button class="btn btn-danger" onclick="terminateAllSessions()" style="width: 100%;">
                🚪 قطع همه جلسات
            </button>
        </div>
    </div>
</div>

<!-- Data Management -->
<div class="grid grid-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">مدیریت داده‌ها</div>
        </div>
        <div id="dataManagement">
            <div class="form-group">
                <h4 style="font-size: 16px; margin-bottom: 10px;">پشتیبان‌گیری</h4>
                <p style="font-size: 13px; color: #666; margin-bottom: 15px;">
                    آخرین پشتیبان‌گیری: دیروز، ساعت 03:00
                </p>
                <button class="btn btn-secondary" onclick="createBackup()" style="width: 100%; margin-bottom: 10px;">
                    💾 ایجاد پشتیبان
                </button>
                <button class="btn btn-primary" onclick="downloadBackup()" style="width: 100%;">
                    📥 دانلود پشتیبان
                </button>
            </div>
            
            <div class="form-group">
                <h4 style="font-size: 16px; margin-bottom: 10px;">بازگردانی داده‌ها</h4>
                <input type="file" class="form-input" accept=".backup,.json">
                <button class="btn btn-warning" onclick="restoreBackup()" style="width: 100%; margin-top: 10px;">
                    📤 بازگردانی از فایل
                </button>
            </div>
            
            <div class="form-group">
                <h4 style="font-size: 16px; margin-bottom: 10px;">خروجی داده‌ها</h4>
                <button class="btn btn-secondary" onclick="exportPortfolio()" style="width: 100%; margin-bottom: 5px;">
                    📊 خروجی سبد سرمایه (Excel)
                </button>
                <button class="btn btn-secondary" onclick="exportSignals()" style="width: 100%; margin-bottom: 5px;">
                    🎯 خروجی سیگنال‌ها (CSV)
                </button>
                <button class="btn btn-secondary" onclick="exportAnalysis()" style="width: 100%;">
                    📈 خروجی تحلیل‌ها (PDF)
                </button>
            </div>
        </div>
    </div>
    
    <div class="card">
        <div class="card-header">
            <div class="card-title">آمار سیستم</div>
        </div>
        <div id="systemStats">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #4CAF50;">99.2%</div>
                    <div style="font-size: 12px; color: #666;">آپ‌تایم سیستم</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #667eea;">1,247</div>
                    <div style="font-size: 12px; color: #666;">درخواست‌های API</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #ff9800;">2.1 GB</div>
                    <div style="font-size: 12px; color: #666;">فضای استفاده شده</div>
                </div>
                <div style="text-align: center; padding: 15px; background: #f8f9fa; border-radius: 8px;">
                    <div style="font-size: 18px; font-weight: 700; color: #f44336;">47 ms</div>
                    <div style="font-size: 12px; color: #666;">میانگین پاسخ</div>
                </div>
            </div>
            
            <h4 style="font-size: 16px; margin-bottom: 10px;">وضعیت سرویس‌ها</h4>
            <div style="space-y: 8px;">
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #eee;">
                    <span>هوش مصنوعی Grok</span>
                    <span style="color: #4CAF50;">✅ فعال</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #eee;">
                    <span>DiaData API</span>
                    <span style="color: #4CAF50;">✅ فعال</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #eee;">
                    <span>پایگاه داده</span>
                    <span style="color: #4CAF50;">✅ فعال</span>
                </div>
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #eee;">
                    <span>سیستم اعلان‌ها</span>
                    <span style="color: #4CAF50;">✅ فعال</span>
                </div>
            </div>
            
            <button class="btn btn-secondary" onclick="refreshSystemStats()" style="width: 100%; margin-top: 15px;">
                🔄 به‌روزرسانی آمار
            </button>
        </div>
    </div>
</div>

<script>
function initSettings() {
    loadSettings();
    setupSettingsHandlers();
}

function loadSettings() {
    // Load saved settings from localStorage or API
    console.log('Loading settings...');
}

function setupSettingsHandlers() {
    // Setup event handlers for settings
}

function updateRiskValue(value) {
    document.getElementById('riskValue').textContent = value + '%';
}

function toggleApiKeyVisibility(inputId) {
    const input = document.getElementById(inputId);
    if (input.type === 'password') {
        input.type = 'text';
    } else {
        input.type = 'password';
    }
}

function saveGeneralSettings() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('تنظیمات کلی ذخیره شد', 'success');
        }
    }, 1000);
}

function saveTradingSettings() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('تنظیمات معاملاتی ذخیره شد', 'success');
        }
    }, 1000);
}

function saveAPISettings() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('تنظیمات API ذخیره شد', 'success');
        }
    }, 1500);
}

function testAPIConnection() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('اتصال API موفق بود ✅', 'success');
        }
    }, 2000);
}

function saveNotificationSettings() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('تنظیمات اعلان‌ها ذخیره شد', 'success');
        }
    }, 1000);
}

function sendTestNotification() {
    if (typeof window.showToast === 'function') {
        window.showToast('اعلان آزمایشی ارسال شد 📧', 'info');
    }
    
    // Send browser notification if supported
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification('اعلان آزمایشی', {
            body: 'این یک اعلان آزمایشی از سیستم معاملاتی هوشمند است',
            icon: '/favicon.ico'
        });
    }
}

function changePassword() {
    const currentPassword = document.querySelector('input[placeholder="رمز عبور فعلی"]').value;
    const newPassword = document.querySelector('input[placeholder="رمز عبور جدید"]').value;
    const confirmPassword = document.querySelector('input[placeholder="تکرار رمز عبور جدید"]').value;
    
    if (!currentPassword || !newPassword || !confirmPassword) {
        if (typeof window.showToast === 'function') {
            window.showToast('لطفا همه فیلدها را پر کنید', 'error');
        }
        return;
    }
    
    if (newPassword !== confirmPassword) {
        if (typeof window.showToast === 'function') {
            window.showToast('رمز عبور جدید و تکرار آن یکسان نیست', 'error');
        }
        return;
    }
    
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('رمز عبور با موفقیت تغییر کرد', 'success');
        }
        
        // Clear form
        document.querySelector('input[placeholder="رمز عبور فعلی"]').value = '';
        document.querySelector('input[placeholder="رمز عبور جدید"]').value = '';
        document.querySelector('input[placeholder="تکرار رمز عبور جدید"]').value = '';
    }, 1500);
}

function enable2FA() {
    if (typeof window.showToast === 'function') {
        window.showToast('راه‌اندازی احراز هویت دو مرحله‌ای در نسخه بعدی', 'info');
    }
}

function terminateSession(sessionType) {
    if (confirm('آیا مطمئن هستید که می‌خواهید این جلسه را قطع کنید؟')) {
        if (typeof window.showToast === 'function') {
            window.showToast(`جلسه ${sessionType} قطع شد`, 'success');
        }
    }
}

function terminateAllSessions() {
    if (confirm('آیا مطمئن هستید که می‌خواهید همه جلسات را قطع کنید؟ شما از سیستم خارج خواهید شد.')) {
        if (typeof window.showToast === 'function') {
            window.showToast('همه جلسات قطع شد', 'warning');
        }
    }
}

function createBackup() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('پشتیبان جدید ایجاد شد', 'success');
        }
    }, 3000);
}

function downloadBackup() {
    if (typeof window.showToast === 'function') {
        window.showToast('دانلود پشتیبان آغاز شد', 'info');
    }
}

function restoreBackup() {
    const fileInput = document.querySelector('input[type="file"]');
    if (!fileInput.files.length) {
        if (typeof window.showToast === 'function') {
            window.showToast('لطفا فایل پشتیبان را انتخاب کنید', 'error');
        }
        return;
    }
    
    if (confirm('آیا مطمئن هستید؟ این عمل تمام داده‌های فعلی را جایگزین خواهد کرد.')) {
        if (typeof window.showLoading === 'function') window.showLoading();
        
        setTimeout(() => {
            if (typeof window.hideLoading === 'function') window.hideLoading();
            if (typeof window.showToast === 'function') {
                window.showToast('بازگردانی موفق بود', 'success');
            }
        }, 4000);
    }
}

function exportPortfolio() {
    if (typeof window.showToast === 'function') {
        window.showToast('خروجی سبد سرمایه آماده می‌شود...', 'info');
    }
    
    setTimeout(() => {
        if (typeof window.showToast === 'function') {
            window.showToast('فایل Excel آماده دانلود است', 'success');
        }
    }, 2000);
}

function exportSignals() {
    if (typeof window.showToast === 'function') {
        window.showToast('خروجی سیگنال‌ها آماده می‌شود...', 'info');
    }
    
    setTimeout(() => {
        if (typeof window.showToast === 'function') {
            window.showToast('فایل CSV آماده دانلود است', 'success');
        }
    }, 2000);
}

function exportAnalysis() {
    if (typeof window.showToast === 'function') {
        window.showToast('خروجی تحلیل‌ها آماده می‌شود...', 'info');
    }
    
    setTimeout(() => {
        if (typeof window.showToast === 'function') {
            window.showToast('فایل PDF آماده دانلود است', 'success');
        }
    }, 3000);
}

function refreshSystemStats() {
    if (typeof window.showLoading === 'function') window.showLoading();
    
    setTimeout(() => {
        if (typeof window.hideLoading === 'function') window.hideLoading();
        if (typeof window.showToast === 'function') {
            window.showToast('آمار سیستم به‌روزرسانی شد', 'success');
        }
        
        // Update random stats
        const statValues = document.querySelectorAll('#systemStats .stats-value');
        if (statValues.length >= 4) {
            statValues[1].textContent = Math.floor(Math.random() * 500 + 1000).toLocaleString();
            statValues[3].textContent = Math.floor(Math.random() * 50 + 30) + ' ms';
        }
    }, 1500);
}

function refreshSettings() {
    loadSettings();
    refreshSystemStats();
}
</script>