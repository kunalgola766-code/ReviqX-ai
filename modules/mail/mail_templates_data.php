<?php
/**
 * mail_templates_data.php
 * Central repository of default modern SaaS email templates for ReviewFlow AI.
 * Styled with modern SaaS card layout, theme colors (#34A853 Google Green, slate palette),
 * IBM Plex Sans & Plus Jakarta Sans typography, and responsive email client compatibility.
 */

class MailTemplatesData {

    /**
     * Get all default templates with metadata and HTML body.
     *
     * @return array
     */
    public static function getDefaultTemplates() {
        return [
            // ══════════════════════════════════════════════════════════════════════
            // 1. AUTHENTICATION & SECURITY
            // ══════════════════════════════════════════════════════════════════════
            'password_reset_otp' => [
                'subject' => 'Your One-Time Password (OTP) - {{app_name}}',
                'description' => 'Sent when a user requests a One-Time Password (OTP) to log in or reset their password.',
                'variables' => 'name, email, otp_code, app_name, app_url',
                'category' => 'Security & Auth',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#34A853 0%,#22c55e 50%,#0ea5e9 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);border:1px solid #a5d6a7;border-radius:14px;font-size:22px;color:#34A853;text-align:center;box-shadow:0 4px 12px rgba(52,168,83,0.18);">🔑</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            One-Time Password (OTP) Verification
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">We received a request to log in or reset the password for your account associated with <strong style="color:#0f172a;">{{email}}</strong>.</p>
          <div style="background:#f0fdf4;border:2px dashed #34a853;border-radius:16px;padding:24px 20px;text-align:center;margin:22px 0;box-shadow:0 4px 14px rgba(52,168,83,0.06);">
            <div style="font-size:11px;text-transform:uppercase;letter-spacing:1.5px;color:#166534;font-weight:700;margin-bottom:8px;">Your One-Time Password</div>
            <div style="font-size:38px;font-weight:800;letter-spacing:8px;color:#15803d;font-family:\'SF Mono\',\'Roboto Mono\',monospace;line-height:1.2;">{{otp_code}}</div>
            <div style="font-size:12px;color:#64748b;margin-top:10px;font-weight:500;">⏱ Valid for 10 minutes &bull; Do not share this code with anyone</div>
          </div>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:16px 20px;margin-bottom:22px;">
            <div style="font-size:12px;font-weight:700;color:#0f172a;text-transform:uppercase;letter-spacing:0.6px;margin-bottom:8px;">How to use this OTP:</div>
            <ol style="margin:0;padding-left:20px;font-size:13.5px;color:#475569;line-height:1.7;">
              <li>Return to the verification screen in your browser.</li>
              <li>Enter the 6-digit code shown above.</li>
              <li>Once verified, you will be instantly logged in to your dashboard.</li>
            </ol>
          </div>
          <p style="font-size:13px;color:#94a3b8;line-height:1.5;margin:0;">If you did not request this OTP, you can safely ignore this email. Your account password remains unchanged and secure.</p>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved. Automated security notification.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'password_reset' => [
                'subject' => 'Reset Your Password - {{app_name}}',
                'description' => 'Sent when a password reset link is requested by the user.',
                'variables' => 'name, email, reset_link, app_name, app_url',
                'category' => 'Security & Auth',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#34A853 0%,#22c55e 50%,#0ea5e9 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);border:1px solid #a5d6a7;border-radius:14px;font-size:22px;color:#34A853;text-align:center;box-shadow:0 4px 12px rgba(52,168,83,0.18);">🔐</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Account Password Reset
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">We received a request to reset the password for your account associated with <strong style="color:#0f172a;">{{email}}</strong>.</p>
          <p style="margin:0 0 22px 0;color:#475569;">Click the button below to choose a new password. For security reasons, this link will expire in <strong>1 hour</strong>.</p>
          <div style="text-align:center;margin:28px 0 24px;">
            <a href="{{reset_link}}" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Reset Password Now &rarr;</a>
          </div>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:14px 18px;margin-bottom:22px;">
            <p style="font-size:12px;color:#64748b;margin:0;line-height:1.6;">If the button doesn\'t work, copy and paste this link into your browser:<br><span style="color:#15803d;word-break:break-all;font-weight:600;">{{reset_link}}</span></p>
          </div>
          <p style="font-size:13px;color:#94a3b8;line-height:1.5;margin:0;">If you did not request a password reset, you can safely ignore this email. Your current password remains secure.</p>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved. Automated security notification.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            // ══════════════════════════════════════════════════════════════════════
            // 2. ONBOARDING & REGISTRATION
            // ══════════════════════════════════════════════════════════════════════
            'welcome' => [
                'subject' => 'Welcome to {{app_name}}! 🚀',
                'description' => 'Sent automatically to new customers when they register.',
                'variables' => 'name, email, payment_plan, app_name, app_url',
                'category' => 'Onboarding',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#34A853 0%,#22c55e 50%,#0ea5e9 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);border:1px solid #a5d6a7;border-radius:14px;font-size:22px;color:#34A853;text-align:center;box-shadow:0 4px 12px rgba(52,168,83,0.18);">★</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Welcome to Reviqx AI
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Welcome to <strong>{{app_name}}</strong>! We are excited to help you automate customer feedback, boost your Google Business ranking, and convert positive customer experiences into verified 5-star Google reviews.</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;margin-bottom:12px;">Your Account Overview</div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Account Email</span>
              <strong style="color:#0f172a;">{{email}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Subscription Plan</span>
              <strong style="color:#15803d;">{{payment_plan}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="color:#64748b;">Account Status</span>
              <span style="display:inline-block;padding:3px 10px;background:#dcfce7;color:#15803d;font-size:12px;font-weight:700;border-radius:6px;">Active</span>
            </div>
          </div>
          <div style="font-size:14px;font-weight:700;color:#0f172a;margin-bottom:10px;">Quick Steps to Get Started:</div>
          <ol style="margin:0 0 24px 0;padding-left:20px;color:#475569;font-size:13.5px;line-height:1.8;">
            <li>Log in and connect your Google Business location.</li>
            <li>Customize and download your branded smart QR review flyers.</li>
            <li>Place your QR stands and start collecting reviews on autopilot!</li>
          </ol>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/dashboard" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Go to Business Dashboard &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'registration' => [
                'subject' => 'Welcome! Confirm your registration - {{app_name}}',
                'description' => 'Sent to users upon registration.',
                'variables' => 'name, email, app_name, app_url',
                'category' => 'Onboarding',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#34A853 0%,#22c55e 50%,#0ea5e9 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);border:1px solid #a5d6a7;border-radius:14px;font-size:22px;color:#34A853;text-align:center;box-shadow:0 4px 12px rgba(52,168,83,0.18);">🚀</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Account Registration Confirmed
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Thank you for registering at <strong>{{app_name}}</strong>. Your account has been created successfully and is ready to use.</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;margin-bottom:12px;">Registration Details</div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Registered Name</span>
              <strong style="color:#0f172a;">{{name}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Login Email</span>
              <strong style="color:#0f172a;">{{email}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="color:#64748b;">Access Status</span>
              <span style="display:inline-block;padding:3px 10px;background:#dcfce7;color:#15803d;font-size:12px;font-weight:700;border-radius:6px;">Ready</span>
            </div>
          </div>
          <p style="margin:0 0 20px 0;color:#475569;">You can now log in to your account and finish connecting your Google Business location to activate your automated review funnel.</p>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=auth/login" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Log In to Your Account &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'onboarding_reminder' => [
                'subject' => 'Complete your setup on {{app_name}}! ⚡',
                'description' => 'Sent automatically to users who registered but haven\'t completed onboarding after 10 minutes.',
                'variables' => 'name, email, app_name, app_url',
                'category' => 'Onboarding',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#34A853 0%,#22c55e 50%,#0ea5e9 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);border:1px solid #a5d6a7;border-radius:14px;font-size:22px;color:#34A853;text-align:center;box-shadow:0 4px 12px rgba(52,168,83,0.18);">⚡</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Complete Your Business Onboarding
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Thank you for registering at <strong>{{app_name}}</strong>! We noticed you haven\'t completed your business profile setup yet.</p>
          <p style="margin:0 0 20px 0;color:#475569;">Setup only takes <strong>2 minutes</strong>! Connect your Google Business listing now to start converting real customer visits into 5-star Google reviews and ranking higher on Google Maps:</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;margin-bottom:12px;">Quick Setup Checklist:</div>
            <div style="font-size:13.5px;color:#334155;line-height:1.8;">
              <div style="margin-bottom:6px;"><span style="color:#34A853;font-weight:bold;margin-right:8px;">✓</span> Enter your business name &amp; location</div>
              <div style="margin-bottom:6px;"><span style="color:#34A853;font-weight:bold;margin-right:8px;">✓</span> Connect your official Google Place ID</div>
              <div><span style="color:#34A853;font-weight:bold;margin-right:8px;">✓</span> Download high-converting QR review flyers</div>
            </div>
          </div>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/onboard" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Complete Onboarding in 2 Mins &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            // ══════════════════════════════════════════════════════════════════════
            // 4. ACCOUNT LIFECYCLE
            // ══════════════════════════════════════════════════════════════════════
            'account_deactivated' => [
                'subject' => 'Your Account has been Deactivated - {{app_name}}',
                'description' => 'Sent to users when their account is suspended or deactivated.',
                'variables' => 'name, email, app_name, app_url',
                'category' => 'Account Lifecycle',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#dc2626 0%,#ea580c 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#fee2e2 0%,#fecaca 100%);border:1px solid #fca5a5;border-radius:14px;font-size:22px;color:#dc2626;text-align:center;box-shadow:0 4px 12px rgba(220,38,38,0.18);">⚠️</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Account Status Notice
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 16px 0;color:#475569;">This email is to notify you that your account associated with <strong style="color:#0f172a;">{{email}}</strong> has been deactivated by an administrator on {{app_name}}.</p>
          <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#991b1b;font-weight:700;margin-bottom:8px;">Current Account State</div>
            <p style="margin:0;font-size:13.5px;color:#b91c1c;line-height:1.65;">Your dashboard login and public QR review redirection have been temporarily suspended. If you have questions regarding this action or require reactivation, please contact support.</p>
          </div>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=frontend/contact" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#dc2626 0%,#b91c1c 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(220,38,38,0.32);letter-spacing:0.2px;">Contact Support for Help &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'account_deleted' => [
                'subject' => 'Your Account has been Deleted - {{app_name}}',
                'description' => 'Sent to users when their account is permanently deleted.',
                'variables' => 'name, email, app_name, app_url',
                'category' => 'Account Lifecycle',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#64748b 0%,#94a3b8 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#f1f5f9 0%,#e2e8f0 100%);border:1px solid #cbd5e1;border-radius:14px;font-size:22px;color:#64748b;text-align:center;box-shadow:0 4px 12px rgba(100,116,139,0.15);">🗑</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f8fafc;border:1px solid #e2e8f0;color:#64748b;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Account Deletion Confirmation
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 16px 0;color:#475569;">This email confirms that your account associated with <strong style="color:#0f172a;">{{email}}</strong> and all associated business profiles, QR codes, and review analytics have been permanently removed from <strong>{{app_name}}</strong>.</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <p style="margin:0;font-size:13.5px;color:#64748b;line-height:1.65;">All customer review funnel data and personal credentials have been expunged from our active database in strict accordance with data privacy regulations.</p>
          </div>
          <p style="margin:0;font-size:13.5px;color:#64748b;line-height:1.65;">Thank you for having been part of our platform. If you ever wish to return in the future, you are always welcome to register a new account.</p>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            // ══════════════════════════════════════════════════════════════════════
            // 5. BILLING & SUBSCRIPTIONS
            // ══════════════════════════════════════════════════════════════════════
            'plan' => [
                'subject' => 'Subscription Plan Updated - {{app_name}}',
                'description' => 'Sent when a user plan or expiration date changes.',
                'variables' => 'name, email, payment_plan, plan_status, app_name, app_url',
                'category' => 'Billing',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#d97706 0%,#f59e0b 50%,#34A853 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#fef3c7 0%,#fde68a 100%);border:1px solid #fcd34d;border-radius:14px;font-size:22px;color:#d97706;text-align:center;box-shadow:0 4px 12px rgba(217,119,6,0.18);">👑</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#fffbeb;border:1px solid #fef3c7;color:#b45309;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Subscription Confirmation
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Your subscription on <strong>{{app_name}}</strong> has been successfully updated. All features and review limits corresponding to your plan are now active.</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;margin-bottom:12px;">Subscription Details</div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Account</span>
              <strong style="color:#0f172a;">{{email}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Active Plan</span>
              <strong style="color:#15803d;">{{payment_plan}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="color:#64748b;">Status</span>
              <span style="display:inline-block;padding:3px 10px;background:#dcfce7;color:#15803d;font-size:12px;font-weight:700;border-radius:6px;">{{plan_status}}</span>
            </div>
          </div>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/billing" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Manage Billing & Invoices &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'plan_updated' => [
                'subject' => 'Your Plan has been Updated - {{app_name}}',
                'description' => 'Sent to users when their plan is upgraded or updated.',
                'variables' => 'name, email, payment_plan, plan_status, app_name, app_url',
                'category' => 'Billing',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#34A853 0%,#22c55e 50%,#0ea5e9 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);border:1px solid #a5d6a7;border-radius:14px;font-size:22px;color:#34A853;text-align:center;box-shadow:0 4px 12px rgba(52,168,83,0.18);">✨</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Plan Upgrade Activated
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Your subscription plan on <strong>{{app_name}}</strong> has been successfully updated! You now have access to higher limits and enhanced features.</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;margin-bottom:12px;">Updated Plan Information</div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Account</span>
              <strong style="color:#0f172a;">{{email}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Current Plan</span>
              <strong style="color:#15803d;">{{payment_plan}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="color:#64748b;">Plan Status</span>
              <span style="display:inline-block;padding:3px 10px;background:#dcfce7;color:#15803d;font-size:12px;font-weight:700;border-radius:6px;">{{plan_status}}</span>
            </div>
          </div>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/dashboard" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Go to Dashboard &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'payment_request' => [
                'subject' => 'Payment & Upgrade Request Received - {{app_name}}',
                'description' => 'Sent to users immediately after they submit a payment proof/request for plan upgrade.',
                'variables' => 'name, email, requested_plan, app_name, app_url',
                'category' => 'Billing',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#0284c7 0%,#34A853 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e0f2fe 0%,#bae6fd 100%);border:1px solid #7dd3fc;border-radius:14px;font-size:22px;color:#0284c7;text-align:center;box-shadow:0 4px 12px rgba(2,132,199,0.18);">💳</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#eff6ff;border:1px solid #bfdbfe;color:#1d4ed8;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Payment & Upgrade Request Received
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Thank you for submitting your plan upgrade request to the <strong style="color:#0f172a;">{{requested_plan}}</strong> tier on {{app_name}}.</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;margin-bottom:12px;">Upgrade Request Status</div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Requested Tier</span>
              <strong style="color:#0f172a;">{{requested_plan}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Account Email</span>
              <strong style="color:#0f172a;">{{email}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="color:#64748b;">Verification Status</span>
              <span style="display:inline-block;padding:3px 10px;background:#fef3c7;color:#b45309;font-size:12px;font-weight:700;border-radius:6px;">In Progress</span>
            </div>
          </div>
          <p style="margin:0 0 20px 0;color:#475569;">We have received your payment reference details. Our billing team is verifying the transaction and your plan will be activated within <strong>1–2 hours</strong>. You will receive an automated confirmation once approved.</p>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/billing" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">View Billing Status &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'billing_7_days' => [
                'subject' => 'Subscription Expiry Notice (7 Days) - {{app_name}}',
                'description' => 'Sent to paid users 7 days before their subscription plan expires.',
                'variables' => 'name, email, payment_plan, expiry_date, app_name, app_url',
                'category' => 'Billing',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#f59e0b 0%,#d97706 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#fffbeb 0%,#fef3c7 100%);border:1px solid #fde68a;border-radius:14px;font-size:22px;color:#d97706;text-align:center;box-shadow:0 4px 12px rgba(217,119,6,0.18);">⏱</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#fffbeb;border:1px solid #fde68a;color:#b45309;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Subscription Expiry Notice (7 Days)
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">This is a friendly reminder that your subscription to the <strong>{{payment_plan}}</strong> plan on {{app_name}} will expire in 7 days on <strong>{{expiry_date}}</strong>.</p>
          <div style="background:#fffbeb;border:1px solid #fef3c7;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#b45309;font-weight:700;margin-bottom:12px;">Subscription Overview</div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #fef3c7;">
              <span style="color:#92400e;">Current Plan</span>
              <strong style="color:#78350f;">{{payment_plan}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #fef3c7;">
              <span style="color:#92400e;">Expiration Date</span>
              <strong style="color:#78350f;">{{expiry_date}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;">
              <span style="color:#92400e;">Status</span>
              <span style="display:inline-block;padding:3px 10px;background:#fde68a;color:#92400e;font-size:12px;font-weight:700;border-radius:6px;">Expiring Soon</span>
            </div>
          </div>
          <p style="margin:0 0 20px 0;color:#475569;">To prevent any disruption to your live QR code funnels, customer reviews, and marketing flyers, please renew your subscription before the expiry date.</p>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/billing" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Renew Subscription Now &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'billing_24_hours_before' => [
                'subject' => 'Urgent: Subscription Expiring in 24 Hours - {{app_name}}',
                'description' => 'Sent to paid users 24 hours before their subscription plan expires.',
                'variables' => 'name, email, payment_plan, expiry_date, app_name, app_url',
                'category' => 'Billing',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#dc2626 0%,#ea580c 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#fee2e2 0%,#fecaca 100%);border:1px solid #fca5a5;border-radius:14px;font-size:22px;color:#dc2626;text-align:center;box-shadow:0 4px 12px rgba(220,38,38,0.18);">⚠️</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Urgent: Subscription Expiring in 24 Hours
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">This is an urgent reminder that your subscription to the <strong>{{payment_plan}}</strong> plan on {{app_name}} will expire in <strong>24 hours</strong> on <strong>{{expiry_date}}</strong>.</p>
          <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#991b1b;font-weight:700;margin-bottom:8px;">Service Interruption Warning</div>
            <p style="margin:0;font-size:13.5px;color:#b91c1c;line-height:1.65;">Once expired, customer QR code scans will be temporarily paused and automated review routing tools will be suspended. Renew immediately to maintain uninterrupted service.</p>
          </div>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/billing" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#dc2626 0%,#b91c1c 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(220,38,38,0.32);letter-spacing:0.2px;">Renew Before Expiration &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'billing_24_hours_after' => [
                'subject' => 'Your subscription has expired - {{app_name}}',
                'description' => 'Sent to paid users 24 hours after their plan has expired.',
                'variables' => 'name, email, payment_plan, app_name, app_url',
                'category' => 'Billing',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#dc2626 0%,#ea580c 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#fee2e2 0%,#fecaca 100%);border:1px solid #fca5a5;border-radius:14px;font-size:22px;color:#dc2626;text-align:center;box-shadow:0 4px 12px rgba(220,38,38,0.18);">✕</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Your Subscription Has Expired
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Your subscription to the <strong>{{payment_plan}}</strong> plan on {{app_name}} has expired.</p>
          <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#991b1b;font-weight:700;margin-bottom:8px;">Account Suspended</div>
            <p style="margin:0;font-size:13.5px;color:#b91c1c;line-height:1.65;">Live QR codes, customer reviews funnel, and flyer customizer canvas are currently restricted. Don\'t worry, your business profile and reviews data are preserved safely.</p>
          </div>
          <p style="margin:0 0 20px 0;color:#475569;">You can restore immediate access to all features at any time by completing your plan renewal.</p>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="{{app_url}}/?route=business/billing" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Reactivate My Account Now &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            // ══════════════════════════════════════════════════════════════════════
            // 6. CUSTOMER & INQUIRIES
            // ══════════════════════════════════════════════════════════════════════
            'reminder' => [
                'subject' => 'Reminder: We value your feedback!',
                'description' => 'Can be sent to customers to remind them to leave a review.',
                'variables' => 'name, email, business_name, funnel_link, app_name, app_url',
                'category' => 'Customer',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#f59e0b 0%,#34A853 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#fef3c7 0%,#fde68a 100%);border:1px solid #fcd34d;border-radius:14px;font-size:22px;color:#d97706;text-align:center;box-shadow:0 4px 12px rgba(217,119,6,0.18);">★</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">{{business_name}}</h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            Customer Experience Review
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hi {{name}},</h2>
          <p style="margin:0 0 18px 0;color:#475569;">Thank you for choosing <strong>{{business_name}}</strong>! We hope you had a wonderful experience with us.</p>
          <p style="margin:0 0 22px 0;color:#475569;">As a local business, genuine customer feedback means the world to our team. It takes less than 30 seconds to share your review on Google:</p>
          <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:16px;padding:24px 20px;text-align:center;margin-bottom:24px;">
            <div style="color:#f59e0b;font-size:26px;margin-bottom:8px;letter-spacing:6px;">★★★★★</div>
            <div style="font-size:13.5px;color:#166534;font-weight:700;margin-bottom:16px;">How was your experience with {{business_name}}?</div>
            <a href="{{funnel_link}}" style="display:inline-block;padding:14px 34px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Leave a Quick Google Review &rarr;</a>
          </div>
          <p style="font-size:13.5px;color:#64748b;margin:0;line-height:1.6;">Thank you for supporting our local business!<br><strong style="color:#0f172a;">{{business_name}} Team</strong></p>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Powered by Reviqx AI</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{business_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ],

            'contact_inquiry' => [
                'subject' => 'New Contact Inquiry: {{inquiry_subject}}',
                'description' => 'Sent to administrator when a visitor submits the website contact form.',
                'variables' => 'inquiry_name, inquiry_email, inquiry_subject, inquiry_message, app_name, app_url',
                'category' => 'Customer',
                'body_html' => '<div style="margin:0;padding:32px 16px;background-color:#f1f5f9;font-family:\'Plus Jakarta Sans\',\'IBM Plex Sans\',-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,sans-serif;-webkit-font-smoothing:antialiased;width:100%;box-sizing:border-box;">
  <table align="center" cellpadding="0" cellspacing="0" role="presentation" style="max-width:580px;width:100%;margin:0 auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:20px;box-shadow:0 12px 32px -8px rgba(15,23,42,0.08),0 4px 12px -4px rgba(15,23,42,0.03);overflow:hidden;border-collapse:separate;">
    <tr>
      <td style="padding:0;">
        <div style="height:4px;background:linear-gradient(90deg,#34A853 0%,#22c55e 50%,#0ea5e9 100%);"></div>
        <div style="text-align:center;padding:32px 28px 24px;border-bottom:1px solid #f1f5f9;background:linear-gradient(180deg,#ffffff 0%,#f8fafc 100%);">
          <div style="display:inline-block;margin-bottom:12px;">
            <span style="display:inline-block;width:48px;height:48px;line-height:48px;background:linear-gradient(135deg,#e8f5e9 0%,#c8e6c9 100%);border:1px solid #a5d6a7;border-radius:14px;font-size:22px;color:#34A853;text-align:center;box-shadow:0 4px 12px rgba(52,168,83,0.18);">💬</span>
          </div>
          <h1 style="color:#0f172a;font-size:23px;margin:0 0 6px 0;font-weight:800;letter-spacing:-0.5px;line-height:1.2;">Reviqx <span style="color:#34A853;">AI</span></h1>
          <div style="display:inline-block;background:#f0fdf4;border:1px solid #bbf7d0;color:#166534;font-size:11px;font-weight:700;padding:4px 14px;border-radius:999px;text-transform:uppercase;letter-spacing:0.8px;">
            New Contact Form Inquiry
          </div>
        </div>
        <div style="padding:32px 32px 28px;color:#334155;font-size:14.5px;line-height:1.65;">
          <h2 style="font-size:18px;font-weight:700;color:#0f172a;margin:0 0 14px 0;letter-spacing:-0.2px;">Hello Admin,</h2>
          <p style="margin:0 0 18px 0;color:#475569;">You have received a new contact inquiry submitted via the <strong>{{app_name}}</strong> website contact form.</p>
          <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:16px;padding:20px;margin-bottom:24px;">
            <div style="font-size:11.5px;text-transform:uppercase;letter-spacing:0.8px;color:#64748b;font-weight:700;margin-bottom:12px;">Inquiry Details</div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Sender Name</span>
              <strong style="color:#0f172a;">{{inquiry_name}}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;">Sender Email</span>
              <strong style="color:#0f172a;"><a href="mailto:{{inquiry_email}}" style="color:#15803d;text-decoration:none;">{{inquiry_email}}</a></strong>
            </div>
            <div style="padding-bottom:10px;margin-bottom:10px;border-bottom:1px solid #f1f5f9;">
              <span style="color:#64748b;display:block;margin-bottom:4px;">Subject</span>
              <strong style="color:#0f172a;">{{inquiry_subject}}</strong>
            </div>
            <div>
              <span style="color:#64748b;display:block;margin-bottom:6px;">Message Content</span>
              <div style="background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;padding:14px 16px;color:#1e293b;font-size:13.5px;line-height:1.65;white-space:pre-wrap;">{{inquiry_message}}</div>
            </div>
          </div>
          <div style="text-align:center;margin:28px 0 16px;">
            <a href="mailto:{{inquiry_email}}?subject=Re:%20{{inquiry_subject}}" style="display:inline-block;padding:14px 36px;background:linear-gradient(135deg,#34A853 0%,#2D9248 100%);color:#ffffff;text-decoration:none;border-radius:12px;font-weight:700;font-size:14.5px;box-shadow:0 4px 14px rgba(52,168,83,0.32);letter-spacing:0.2px;">Reply to Inquiry Directly &rarr;</a>
          </div>
        </div>
        <div style="padding:22px 28px;background:#f8fafc;border-top:1px solid #f1f5f9;text-align:center;font-size:12px;color:#94a3b8;line-height:1.6;">
          <div style="margin-bottom:14px;">
            <a href="https://www.instagram.com/reviewflowai.in/" target="_blank" style="display:inline-block;padding:7px 18px;background:#ffffff;border:1px solid #e2e8f0;border-radius:999px;color:#e1306c;font-weight:700;font-size:12px;text-decoration:none;box-shadow:0 1px 3px rgba(0,0,0,0.04);">
              <span style="display:inline-block;margin-right:5px;font-size:13px;">📸</span> Follow us on Instagram: <span style="color:#0f172a;font-weight:600;">@reviewflowai.in</span>
            </a>
          </div>
          <p style="margin:0 0 4px;font-weight:600;color:#64748b;font-size:12.5px;">Reviqx AI &bull; Smart Google Business Review Automation</p>
          <p style="margin:0;color:#94a3b8;">&copy; {{app_name}}. All rights reserved.</p>
        </div>
      </td>
    </tr>
  </table>
</div>'
            ]
        ];
    }
}
