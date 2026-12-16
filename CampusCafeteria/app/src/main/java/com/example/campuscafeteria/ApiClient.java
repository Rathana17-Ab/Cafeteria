package com.example.campuscafeteria;

import android.app.AlertDialog;
import android.content.Context;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.net.Uri;
import android.os.Build;
import android.os.Handler;
import android.os.Looper;
import android.text.InputType;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.ByteArrayOutputStream;
import java.io.DataOutputStream;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.text.NumberFormat;
import java.util.Iterator;
import java.util.Locale;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * Lightweight, zero-dependency REST API client connecting the CampusCafeteria Android app
 * to the CampusBite Laravel /api/v1 backend (Sanctum Bearer Auth, XAMPP & Artisan Serve auto-discovery).
 */
public final class ApiClient {

    public static final String PREF_NAME = "UserSession";
    private static final String KEY_BASE_URL = "apiBaseUrl";
    private static final String KEY_CUSTOM_PINNED = "apiBaseUrlPinned";

    // Default host presets for Android Emulator & Physical Wi-Fi Device
    public static final String EMULATOR_ARTISAN = "http://10.0.2.2:8000";
    public static final String EMULATOR_XAMPP = "http://10.0.2.2/CafeteriaApp/public";
    public static final String LAN_ARTISAN = "http://192.168.18.25:8000";
    public static final String LAN_XAMPP = "http://192.168.18.25/CafeteriaApp/public";

    private static final ExecutorService EXECUTOR = Executors.newFixedThreadPool(4);
    private static final Handler MAIN_HANDLER = new Handler(Looper.getMainLooper());

    public interface ApiCallback {
        void onSuccess(String rawBody, int statusCode);
        void onError(String message, int statusCode);
    }

    private ApiClient() {}

    public static boolean isEmulator() {
        String fp = Build.FINGERPRINT != null ? Build.FINGERPRINT : "";
        String model = Build.MODEL != null ? Build.MODEL : "";
        String product = Build.PRODUCT != null ? Build.PRODUCT : "";
        String brand = Build.BRAND != null ? Build.BRAND : "";
        String device = Build.DEVICE != null ? Build.DEVICE : "";
        return fp.startsWith("generic")
                || fp.startsWith("unknown")
                || model.contains("google_sdk")
                || model.contains("Emulator")
                || model.contains("Android SDK built for")
                || product.contains("sdk")
                || (brand.startsWith("generic") && device.startsWith("generic"));
    }

    public static String normalizeServerRoot(String rawUrl) {
        if (rawUrl == null) return isEmulator() ? EMULATOR_ARTISAN : LAN_ARTISAN;
        String clean = rawUrl.trim();
        if (clean.isEmpty()) return isEmulator() ? EMULATOR_ARTISAN : LAN_ARTISAN;
        if (!clean.startsWith("http://") && !clean.startsWith("https://")) {
            clean = "http://" + clean;
        }
        while (clean.endsWith("/")) {
            clean = clean.substring(0, clean.length() - 1);
        }
        if (clean.endsWith("/api/v1")) {
            clean = clean.substring(0, clean.length() - 7);
        } else if (clean.endsWith("/api")) {
            clean = clean.substring(0, clean.length() - 4);
        }
        return clean;
    }

    public static String getServerRoot(Context context) {
        SharedPreferences pref = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE);
        String saved = pref.getString(KEY_BASE_URL, null);
        if (saved != null && !saved.trim().isEmpty()) {
            return normalizeServerRoot(saved);
        }
        return isEmulator() ? EMULATOR_ARTISAN : LAN_ARTISAN;
    }

    public static void setServerRoot(Context context, String rawUrl, boolean userPinned) {
        String normalized = normalizeServerRoot(rawUrl);
        context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
                .edit()
                .putString(KEY_BASE_URL, normalized)
                .putBoolean(KEY_CUSTOM_PINNED, userPinned)
                .apply();
    }

    public static String getToken(Context context) {
        return context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
                .getString("authToken", null);
    }

    public static boolean hasToken(Context context) {
        String token = getToken(context);
        return token != null && !token.trim().isEmpty();
    }

    public static String formatKhr(int khr) {
        return NumberFormat.getIntegerInstance(Locale.US).format(khr) + "៛";
    }

    public static String formatPriceDisplay(int khr, double usd) {
        if (usd > 0) {
            return String.format(Locale.US, "%s ($%.2f)", formatKhr(khr), usd);
        }
        return formatKhr(khr);
    }

    /**
     * Save authenticated user profile + wallet data returned by /api/v1/login, /register, or /me.
     */
    public static void saveUserSession(Context context, JSONObject userJson, String token, Boolean rememberMe) {
        if (userJson == null) return;
        SharedPreferences pref = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE);
        SharedPreferences.Editor editor = pref.edit();

        editor.putBoolean("isLoggedIn", true);
        editor.putBoolean("isGuest", false);
        if (token != null && !token.isEmpty()) {
            editor.putString("authToken", token);
        }
        if (rememberMe != null) {
            editor.putBoolean("isRemembered", rememberMe);
        }

        editor.putInt("userId", userJson.optInt("id", 0));
        String name = userJson.optString("name", "Student");
        String email = userJson.optString("email", "");
        String studentId = userJson.optString("student_id", "");
        if (studentId.isEmpty() || "null".equalsIgnoreCase(studentId)) {
            studentId = userJson.optString("campus_id", email);
        }
        String role = userJson.optString("role", userJson.optBoolean("is_admin", false) ? "ADMIN" : "USER");
        String avatarUrl = userJson.isNull("avatar_url") ? null : userJson.optString("avatar_url", null);

        editor.putString("userName", name);
        editor.putString("userEmail", email);
        editor.putString("studentId", studentId);
        editor.putString("userRole", role);
        editor.putInt("bitePoints", userJson.optInt("bite_points", 0));
        editor.putInt("walletBalanceCents", userJson.optInt("wallet_balance_cents", 0));
        editor.putInt("walletBalanceKhr", userJson.optInt("wallet_balance_khr", 0));
        editor.putString("formattedWalletBalance", userJson.optString("formatted_wallet_balance", "$0.00"));
        editor.putString("formattedWalletBalanceKhr", userJson.optString("formatted_wallet_balance_khr", "0 ៛"));
        editor.putInt("profileOrdersCount", userJson.optInt("orders_count", 0));
        editor.putInt("profileTotalSpentKhr", userJson.optInt("total_spent_khr", 0));
        editor.putString("formattedTotalSpent", userJson.optString("formatted_total_spent", "$0.00"));

        if (avatarUrl != null && !avatarUrl.isEmpty() && !"null".equalsIgnoreCase(avatarUrl)) {
            editor.putString("remoteAvatarUrl", avatarUrl);
        } else {
            editor.remove("remoteAvatarUrl");
        }

        editor.apply();
    }

    public static void get(Context context, String endpointPath, ApiCallback callback) {
        request(context, "GET", endpointPath, null, callback);
    }

    public static void post(Context context, String endpointPath, JSONObject body, ApiCallback callback) {
        request(context, "POST", endpointPath, body, callback);
    }

    public static void delete(Context context, String endpointPath, ApiCallback callback) {
        request(context, "DELETE", endpointPath, null, callback);
    }

    public static void request(
            Context context,
            String method,
            String endpointPath,
            JSONObject jsonBody,
            ApiCallback callback
    ) {
        final Context appCtx = context.getApplicationContext();
        EXECUTOR.execute(() -> {
            String path = endpointPath.startsWith("/") ? endpointPath : ("/" + endpointPath);
            String root = getServerRoot(appCtx);

            HttpResult result = executeHttp(appCtx, method, root + "/api/v1" + path, jsonBody);

            // Smart auto-discovery fallback if server wasn't reachable on the initial default URL
            if (result.networkFailure) {
                boolean isPinned = appCtx.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
                        .getBoolean(KEY_CUSTOM_PINNED, false);
                String[] candidates = isPinned
                        ? new String[]{root + "/public"}
                        : (isEmulator()
                            ? new String[]{EMULATOR_ARTISAN, EMULATOR_XAMPP, LAN_ARTISAN, LAN_XAMPP}
                            : new String[]{LAN_ARTISAN, LAN_XAMPP, root + "/public", EMULATOR_ARTISAN, EMULATOR_XAMPP});

                for (String candidate : candidates) {
                    String norm = normalizeServerRoot(candidate);
                    if (norm.equals(root)) continue;
                    if (pingRootSync(norm)) {
                        setServerRoot(appCtx, norm, false);
                        result = executeHttp(appCtx, method, norm + "/api/v1" + path, jsonBody);
                        break;
                    }
                }
            }

            final HttpResult finalResult = result;
            MAIN_HANDLER.post(() -> {
                if (callback == null) return;
                if (finalResult.statusCode >= 200 && finalResult.statusCode < 300) {
                    callback.onSuccess(finalResult.body, finalResult.statusCode);
                } else {
                    callback.onError(finalResult.errorMessage, finalResult.statusCode);
                }
            });
        });
    }

    /**
     * Multipart file upload for student avatar photo (POST /api/v1/me/avatar).
     */
    public static void uploadImageUri(
            Context context,
            String endpointPath,
            String fieldName,
            Uri imageUri,
            ApiCallback callback
    ) {
        final Context appCtx = context.getApplicationContext();
        EXECUTOR.execute(() -> {
            String boundary = "----CampusBiteBoundary" + System.currentTimeMillis();
            String path = endpointPath.startsWith("/") ? endpointPath : ("/" + endpointPath);
            String fullUrl = getServerRoot(appCtx) + "/api/v1" + path;
            HttpURLConnection conn = null;

            try {
                InputStream fileIn = appCtx.getContentResolver().openInputStream(imageUri);
                if (fileIn == null) {
                    postError(callback, "មិនអាចអានរូបភាពនេះបានទេ (Cannot read selected image).", 0);
                    return;
                }
                ByteArrayOutputStream buffer = new ByteArrayOutputStream();
                byte[] chunk = new byte[4096];
                int n;
                while ((n = fileIn.read(chunk)) != -1) {
                    buffer.write(chunk, 0, n);
                }
                fileIn.close();
                byte[] imageBytes = buffer.toByteArray();

                conn = (HttpURLConnection) new URL(fullUrl).openConnection();
                conn.setConnectTimeout(8000);
                conn.setReadTimeout(15000);
                conn.setDoOutput(true);
                conn.setRequestMethod("POST");
                conn.setRequestProperty("Accept", "application/json");
                conn.setRequestProperty("Content-Type", "multipart/form-data; boundary=" + boundary);

                String token = getToken(appCtx);
                if (token != null && !token.isEmpty()) {
                    conn.setRequestProperty("Authorization", "Bearer " + token);
                }

                DataOutputStream dos = new DataOutputStream(conn.getOutputStream());
                dos.writeBytes("--" + boundary + "\r\n");
                dos.writeBytes("Content-Disposition: form-data; name=\"" + fieldName + "\"; filename=\"avatar.jpg\"\r\n");
                dos.writeBytes("Content-Type: image/jpeg\r\n\r\n");
                dos.write(imageBytes);
                dos.writeBytes("\r\n--" + boundary + "--\r\n");
                dos.flush();
                dos.close();

                int code = conn.getResponseCode();
                String body = readStream(code >= 200 && code < 400 ? conn.getInputStream() : conn.getErrorStream());
                if (code >= 200 && code < 300) {
                    MAIN_HANDLER.post(() -> {
                        if (callback != null) callback.onSuccess(body, code);
                    });
                } else {
                    postError(callback, parseErrorMessage(body, code), code);
                }
            } catch (Exception e) {
                postError(callback, "បរាជ័យក្នុងការបង្ហោះរូបភាព៖ " + e.getMessage(), 0);
            } finally {
                if (conn != null) conn.disconnect();
            }
        });
    }

    private static void postError(ApiCallback callback, String msg, int code) {
        MAIN_HANDLER.post(() -> {
            if (callback != null) callback.onError(msg, code);
        });
    }

    private static boolean pingRootSync(String root) {
        HttpURLConnection conn = null;
        try {
            conn = (HttpURLConnection) new URL(root + "/api/v1/ping").openConnection();
            conn.setConnectTimeout(1800);
            conn.setReadTimeout(2000);
            conn.setRequestMethod("GET");
            conn.setRequestProperty("Accept", "application/json");
            int code = conn.getResponseCode();
            return code == 200;
        } catch (Exception ignored) {
            return false;
        } finally {
            if (conn != null) conn.disconnect();
        }
    }

    private static class HttpResult {
        int statusCode;
        String body;
        String errorMessage;
        boolean networkFailure;
    }

    private static HttpResult executeHttp(Context ctx, String method, String fullUrl, JSONObject jsonBody) {
        HttpResult res = new HttpResult();
        HttpURLConnection conn = null;
        try {
            conn = (HttpURLConnection) new URL(fullUrl).openConnection();
            conn.setConnectTimeout(6000);
            conn.setReadTimeout(10000);
            conn.setRequestMethod(method);
            conn.setRequestProperty("Accept", "application/json");

            String token = getToken(ctx);
            if (token != null && !token.isEmpty()) {
                conn.setRequestProperty("Authorization", "Bearer " + token);
            }

            if (jsonBody != null && ("POST".equals(method) || "PUT".equals(method) || "PATCH".equals(method))) {
                conn.setDoOutput(true);
                conn.setRequestProperty("Content-Type", "application/json; charset=UTF-8");
                byte[] payload = jsonBody.toString().getBytes(StandardCharsets.UTF_8);
                OutputStream os = conn.getOutputStream();
                os.write(payload);
                os.flush();
                os.close();
            }

            res.statusCode = conn.getResponseCode();
            InputStream stream = (res.statusCode >= 200 && res.statusCode < 400)
                    ? conn.getInputStream()
                    : conn.getErrorStream();
            res.body = readStream(stream);

            if (res.statusCode == 404 && (res.body == null || !res.body.trim().startsWith("{"))) {
                // Non-JSON 404 from Apache directory root means wrong base path (e.g. missing /public)
                res.networkFailure = true;
                res.errorMessage = "រកមិនឃើញ API Endpoint (404). សូមពិនិត្យ Server URL ក្នុង ⚙️ Server Config!";
            } else if (res.statusCode < 200 || res.statusCode >= 300) {
                res.errorMessage = parseErrorMessage(res.body, res.statusCode);
            }
        } catch (Exception e) {
            res.statusCode = 0;
            res.networkFailure = true;
            res.errorMessage = "មិនអាចភ្ជាប់ទៅ Server (" + getServerRoot(ctx) + ") បានទេ។ សូមបើក Laravel Server ឬកែ URL ក្នុង ⚙️ Server Config!";
        } finally {
            if (conn != null) conn.disconnect();
        }
        return res;
    }

    private static String readStream(InputStream stream) {
        if (stream == null) return "";
        try (BufferedReader reader = new BufferedReader(new InputStreamReader(stream, StandardCharsets.UTF_8))) {
            StringBuilder sb = new StringBuilder();
            String line;
            while ((line = reader.readLine()) != null) {
                sb.append(line);
            }
            return sb.toString();
        } catch (Exception e) {
            return "";
        }
    }

    private static String parseErrorMessage(String rawBody, int statusCode) {
        if (rawBody != null && !rawBody.isEmpty()) {
            try {
                JSONObject json = new JSONObject(rawBody);
                if (json.has("errors")) {
                    JSONObject errors = json.optJSONObject("errors");
                    if (errors != null) {
                        Iterator<String> keys = errors.keys();
                        if (keys.hasNext()) {
                            JSONArray firstArr = errors.optJSONArray(keys.next());
                            if (firstArr != null && firstArr.length() > 0) {
                                return firstArr.optString(0);
                            }
                        }
                    }
                }
                if (json.has("message")) {
                    String msg = json.optString("message");
                    if (!msg.isEmpty()) return msg;
                }
            } catch (Exception ignored) {}
        }
        if (statusCode == 401) return "សូម Login ម្តងទៀត (Session Expired / Unauthorized).";
        if (statusCode == 403) return "អ្នកមិនមានសិទ្ធិប្រើមុខងារនេះទេ (Forbidden).";
        return "កំហុសប្រព័ន្ធ (HTTP " + statusCode + ")";
    }

    /**
     * Interactive Server API Configuration Dialog for switching between Android Emulator & Wi-Fi Phone.
     */
    public static void showServerConfigDialog(Context activityContext, Runnable onSavedCallback) {
        LinearLayout layout = new LinearLayout(activityContext);
        layout.setOrientation(LinearLayout.VERTICAL);
        int pad = (int) (20 * activityContext.getResources().getDisplayMetrics().density);
        layout.setPadding(pad, pad / 2, pad, pad / 2);

        TextView help = new TextView(activityContext);
        help.setText("ភ្ជាប់ App ទៅកាន់ Website & System Server៖\n• Emulator + artisan serve: 10.0.2.2:8000\n• Emulator + XAMPP: 10.0.2.2/CafeteriaApp/public\n• ទូរស័ព្ទពិត (Wi-Fi): ប្រើ IP កុំព្យូទ័រ Mac របស់អ្នក");
        help.setTextSize(12.5f);
        help.setTextColor(Color.parseColor("#555555"));
        layout.addView(help);

        final EditText input = new EditText(activityContext);
        input.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        input.setText(getServerRoot(activityContext));
        input.setHint("http://192.168.x.x:8000");
        LinearLayout.LayoutParams inputLp = new LinearLayout.LayoutParams(
                LinearLayout.LayoutParams.MATCH_PARENT,
                LinearLayout.LayoutParams.WRAP_CONTENT
        );
        inputLp.topMargin = pad / 2;
        inputLp.bottomMargin = pad / 3;
        input.setLayoutParams(inputLp);
        layout.addView(input);

        String[][] presets = new String[][]{
                {"📱 Emulator (php artisan serve :8000)", EMULATOR_ARTISAN},
                {"📱 Emulator (XAMPP Apache)", EMULATOR_XAMPP},
                {"📶 Wi-Fi Phone (192.168.18.25:8000)", LAN_ARTISAN},
                {"📶 Wi-Fi Phone (XAMPP 192.168.18.25)", LAN_XAMPP}
        };

        for (String[] preset : presets) {
            Button btn = new Button(activityContext);
            btn.setAllCaps(false);
            btn.setTextSize(12f);
            btn.setText(preset[0]);
            btn.setOnClickListener(v -> input.setText(preset[1]));
            layout.addView(btn);
        }

        final TextView statusTv = new TextView(activityContext);
        statusTv.setTextSize(12.5f);
        statusTv.setPadding(0, pad / 3, 0, 0);
        layout.addView(statusTv);

        Button testBtn = new Button(activityContext);
        testBtn.setAllCaps(false);
        testBtn.setText("🔌 សាកល្បងភ្ជាប់ (Test Connection)");
        testBtn.setOnClickListener(v -> {
            String candidate = normalizeServerRoot(input.getText().toString());
            statusTv.setText("កំពុងភ្ជាប់ទៅ " + candidate + " ...");
            statusTv.setTextColor(Color.parseColor("#F37A20"));
            EXECUTOR.execute(() -> {
                boolean ok = pingRootSync(candidate);
                final String found = ok ? candidate : (pingRootSync(candidate + "/public") ? candidate + "/public" : null);
                MAIN_HANDLER.post(() -> {
                    if (found != null) {
                        input.setText(found);
                        statusTv.setText("✅ ភ្ជាប់ជោគជ័យទៅ CampusBite API (" + found + ")!");
                        statusTv.setTextColor(Color.parseColor("#2E7D32"));
                    } else {
                        statusTv.setText("❌ មិនអាចភ្ជាប់បានទេ។ សូមពិនិត្យថា php artisan serve --host=0.0.0.0 ឬ XAMPP Apache កំពុងដំណើរការ។");
                        statusTv.setTextColor(Color.parseColor("#C62828"));
                    }
                });
            });
        });
        layout.addView(testBtn);

        new AlertDialog.Builder(activityContext)
                .setTitle("⚙️ កំណត់ Server API")
                .setView(layout)
                .setPositiveButton("រក្សាទុក (Save)", (dialog, which) -> {
                    String url = normalizeServerRoot(input.getText().toString());
                    setServerRoot(activityContext, url, true);
                    Toast.makeText(activityContext, "បានរក្សាទុក Server: " + url, Toast.LENGTH_SHORT).show();
                    if (onSavedCallback != null) onSavedCallback.run();
                })
                .setNeutralButton("Auto-Detect", (dialog, which) -> {
                    activityContext.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)
                            .edit()
                            .remove(KEY_BASE_URL)
                            .putBoolean(KEY_CUSTOM_PINNED, false)
                            .apply();
                    Toast.makeText(activityContext, "បានប្តូរទៅ Auto-Detect Server!", Toast.LENGTH_SHORT).show();
                    if (onSavedCallback != null) onSavedCallback.run();
                })
                .setNegativeButton("បោះបង់", null)
                .show();
    }
}
