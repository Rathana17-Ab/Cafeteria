package com.example.campuscafeteria;

import android.content.Intent;
import android.content.SharedPreferences;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import androidx.appcompat.app.AppCompatActivity;

import org.json.JSONObject;

public class SplashActivity extends AppCompatActivity {

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_splash);

        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        boolean isLoggedIn = pref.getBoolean("isLoggedIn", false);
        boolean isGuest = pref.getBoolean("isGuest", false);
        boolean hasToken = ApiClient.hasToken(this);

        // Migrate legacy offline mock sessions that lack a Sanctum API token
        if (isLoggedIn && !hasToken) {
            pref.edit().putBoolean("isLoggedIn", false).apply();
            isLoggedIn = false;
        }

        if (isLoggedIn && hasToken) {
            final boolean[] navigated = {false};

            ApiClient.get(this, "/me", new ApiClient.ApiCallback() {
                @Override
                public void onSuccess(String rawBody, int statusCode) {
                    try {
                        JSONObject userJson = new JSONObject(rawBody);
                        ApiClient.saveUserSession(SplashActivity.this, userJson, null, null);
                    } catch (Exception ignored) {}
                }

                @Override
                public void onError(String message, int statusCode) {
                    if (statusCode == 401 && !navigated[0]) {
                        navigated[0] = true;
                        pref.edit().putBoolean("isLoggedIn", false).remove("authToken").apply();
                        startActivity(new Intent(SplashActivity.this, MainActivity.class));
                        finish();
                    }
                }
            });

            new Handler(Looper.getMainLooper()).postDelayed(() -> {
                if (navigated[0]) return;
                navigated[0] = true;
                boolean stillValid = pref.getBoolean("isLoggedIn", false) && ApiClient.hasToken(this);
                Intent intent = new Intent(SplashActivity.this, stillValid ? HomeActivity.class : MainActivity.class);
                startActivity(intent);
                finish();
            }, 1500);
        } else {
            final boolean openHomeAsGuest = isGuest;
            new Handler(Looper.getMainLooper()).postDelayed(() -> {
                Intent intent = new Intent(SplashActivity.this, openHomeAsGuest ? HomeActivity.class : MainActivity.class);
                startActivity(intent);
                finish();
            }, 1500);
        }
    }
}
