package com.example.campuscafeteria;

import android.app.AlertDialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.res.Configuration;
import android.os.Build;
import android.os.Bundle;
import android.text.InputType;
import android.text.method.HideReturnsTransformationMethod;
import android.text.method.PasswordTransformationMethod;
import android.view.View;
import android.widget.Button;
import android.widget.CheckBox;
import android.widget.EditText;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.RadioButton;
import android.widget.TextView;
import android.widget.Toast;
import androidx.appcompat.app.AppCompatActivity;

import org.json.JSONObject;

import java.util.Locale;

public class MainActivity extends AppCompatActivity {

    private EditText etStudentId, etPassword;
    private ImageView imgTogglePassword;
    private Button btnLogin, btnRegister, btnGuest;
    private RadioButton radioLang;
    private TextView tvForgot;
    private boolean isPasswordVisible = false;
    private boolean isKhmer = true;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_main);

        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);

        etStudentId = findViewById(R.id.etStudentId);
        etPassword = findViewById(R.id.etPassword);
        imgTogglePassword = findViewById(R.id.imgTogglePassword);
        btnLogin = findViewById(R.id.btnLogin);
        btnRegister = findViewById(R.id.btnRegister);
        btnGuest = findViewById(R.id.btnGuest);
        radioLang = findViewById(R.id.radioLang);
        tvForgot = findViewById(R.id.tvForgot);
        CheckBox chkRememberMe = findViewById(R.id.chkRememberMe);

        etStudentId.setHint("Student ID ឬ Email (e.g. john@university.edu)");

        View ivLogo = findViewById(R.id.ivAppLogo);
        if (ivLogo != null) {
            ivLogo.setOnLongClickListener(v -> {
                ApiClient.showServerConfigDialog(this, null);
                return true;
            });
        }

        View tvServerSettings = findViewById(R.id.tvServerSettings);
        if (tvServerSettings != null) {
            tvServerSettings.setOnClickListener(v -> ApiClient.showServerConfigDialog(this, null));
        }

        imgTogglePassword.setOnClickListener(v -> {
            if (isPasswordVisible) {
                etPassword.setTransformationMethod(PasswordTransformationMethod.getInstance());
                imgTogglePassword.setImageResource(android.R.drawable.ic_menu_view);
                isPasswordVisible = false;
            } else {
                etPassword.setTransformationMethod(HideReturnsTransformationMethod.getInstance());
                imgTogglePassword.setImageResource(android.R.drawable.ic_menu_close_clear_cancel);
                isPasswordVisible = true;
            }
            etPassword.setSelection(etPassword.getText().length());
        });

        radioLang.setOnClickListener(v -> {
            if (isKhmer) {
                setAppLocale("en");
                isKhmer = false;
            } else {
                setAppLocale("km");
                isKhmer = true;
            }
        });

        boolean isRemembered = pref.getBoolean("isRemembered", false);
        if (isRemembered) {
            String savedLogin = pref.getString("savedLoginInput", pref.getString("studentId", ""));
            etStudentId.setText(savedLogin);
            if (chkRememberMe != null) chkRememberMe.setChecked(true);
        }

        // Real API Login (Sanctum Token)
        btnLogin.setOnClickListener(v -> {
            String idOrEmail = etStudentId.getText().toString().trim();
            String pass = etPassword.getText().toString();

            if (idOrEmail.isEmpty()) {
                etStudentId.setError("សូមបញ្ចូល Student ID ឬ Email!");
                return;
            }
            if (pass.isEmpty()) {
                etPassword.setError("សូមបញ្ចូល Password!");
                return;
            }

            final String originalText = btnLogin.getText().toString();
            btnLogin.setEnabled(false);
            btnLogin.setText("កំពុងភ្ជាប់ទៅប្រព័ន្ធ...");

            try {
                JSONObject payload = new JSONObject();
                payload.put("login", idOrEmail);
                payload.put("password", pass);
                payload.put("device_name", Build.MODEL != null ? Build.MODEL : "android-student");

                boolean remember = chkRememberMe != null && chkRememberMe.isChecked();

                ApiClient.post(this, "/login", payload, new ApiClient.ApiCallback() {
                    @Override
                    public void onSuccess(String rawBody, int statusCode) {
                        btnLogin.setEnabled(true);
                        btnLogin.setText(originalText);
                        try {
                            JSONObject resp = new JSONObject(rawBody);
                            String token = resp.optString("token", "");
                            JSONObject user = resp.optJSONObject("user");

                            ApiClient.saveUserSession(MainActivity.this, user, token, remember);
                            pref.edit().putString("savedLoginInput", remember ? idOrEmail : "").apply();

                            String name = user != null ? user.optString("name", idOrEmail) : idOrEmail;
                            String role = user != null ? user.optString("role", "USER") : "USER";
                            Toast.makeText(
                                    MainActivity.this,
                                    "ស្វាគមន៍ " + name + " (" + role + ")! ✅",
                                    Toast.LENGTH_SHORT
                            ).show();

                            startActivity(new Intent(MainActivity.this, HomeActivity.class));
                            finish();
                        } catch (Exception e) {
                            Toast.makeText(MainActivity.this, "បញ្ហាទិន្នន័យពី Server: " + e.getMessage(), Toast.LENGTH_LONG).show();
                        }
                    }

                    @Override
                    public void onError(String message, int statusCode) {
                        btnLogin.setEnabled(true);
                        btnLogin.setText(originalText);
                        Toast.makeText(MainActivity.this, message, Toast.LENGTH_LONG).show();
                    }
                });
            } catch (Exception e) {
                btnLogin.setEnabled(true);
                btnLogin.setText(originalText);
                Toast.makeText(this, e.getMessage(), Toast.LENGTH_SHORT).show();
            }
        });

        // Real API Student Registration Dialog
        btnRegister.setOnClickListener(v -> showRegistrationDialog(chkRememberMe != null && chkRememberMe.isChecked()));

        // Guest Mode (Live catalog browsing without auth token)
        btnGuest.setOnClickListener(v -> {
            pref.edit()
                    .putBoolean("isGuest", true)
                    .putBoolean("isLoggedIn", false)
                    .remove("authToken")
                    .apply();

            startActivity(new Intent(MainActivity.this, HomeActivity.class));
            finish();
        });

        tvForgot.setOnClickListener(v -> {
            new AlertDialog.Builder(this)
                    .setTitle("ជំនួយការចូលប្រើប្រាស់ (Account Help)")
                    .setMessage("អ្នកអាច Login ដោយប្រើគណនីដូចគ្នានឹង Website CampusBite៖\n\n"
                            + "• គណនីនិស្សិតសាកល្បង៖\n  john@university.edu (ឬវាយ john)\n  Password: password\n\n"
                            + "• គណនី Admin/Staff៖\n  admin@university.edu (ឬវាយ admin)\n  Password: password\n\n"
                            + "• ឬចុចប៊ូតុង Register ដើម្បីបង្កើតគណនីនិស្សិតថ្មីភ្លាមៗ!")
                    .setPositiveButton("យល់ព្រម", null)
                    .setNeutralButton("⚙️ Server Config", (d, w) -> ApiClient.showServerConfigDialog(this, null))
                    .show();
        });
    }

    private void showRegistrationDialog(boolean rememberMe) {
        int pad = (int) (20 * getResources().getDisplayMetrics().density);
        LinearLayout container = new LinearLayout(this);
        container.setOrientation(LinearLayout.VERTICAL);
        container.setPadding(pad, pad / 2, pad, 0);

        String typedId = etStudentId.getText().toString().trim();
        String typedPass = etPassword.getText().toString();

        final EditText etName = new EditText(this);
        etName.setHint("ឈ្មោះពេញ (Full Name)");
        etName.setSingleLine(true);
        container.addView(etName);

        final EditText etStuId = new EditText(this);
        etStuId.setHint("អត្តលេខនិស្សិត (Student ID, e.g. STU2026)");
        etStuId.setSingleLine(true);
        if (!typedId.isEmpty() && !typedId.contains("@")) {
            etStuId.setText(typedId);
        }
        container.addView(etStuId);

        final EditText etEmail = new EditText(this);
        etEmail.setHint("អ៊ីមែល (Email - ស្រេចចិត្ត បើមាន Student ID)");
        etEmail.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_EMAIL_ADDRESS);
        etEmail.setSingleLine(true);
        if (typedId.contains("@")) {
            etEmail.setText(typedId);
        }
        container.addView(etEmail);

        final EditText etPass = new EditText(this);
        etPass.setHint("លេខសម្ងាត់ (Password យ៉ាងតិច 8 ខ្ទង់)");
        etPass.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        etPass.setSingleLine(true);
        if (!typedPass.isEmpty()) {
            etPass.setText(typedPass);
        }
        container.addView(etPass);

        final EditText etPassConfirm = new EditText(this);
        etPassConfirm.setHint("បញ្ជាក់លេខសម្ងាត់ (Confirm Password)");
        etPassConfirm.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        etPassConfirm.setSingleLine(true);
        if (!typedPass.isEmpty()) {
            etPassConfirm.setText(typedPass);
        }
        container.addView(etPassConfirm);

        AlertDialog dialog = new AlertDialog.Builder(this)
                .setTitle("ចុះឈ្មោះនិស្សិតថ្មី (Student Register)")
                .setView(container)
                .setPositiveButton("ចុះឈ្មោះ (Register)", null)
                .setNegativeButton("បោះបង់", null)
                .create();

        dialog.setOnShowListener(dlg -> {
            Button positive = dialog.getButton(AlertDialog.BUTTON_POSITIVE);
            positive.setOnClickListener(btn -> {
                String name = etName.getText().toString().trim();
                String stuId = etStuId.getText().toString().trim();
                String email = etEmail.getText().toString().trim();
                String password = etPass.getText().toString();
                String confirm = etPassConfirm.getText().toString();

                if (stuId.isEmpty() && email.isEmpty()) {
                    stuId = "STU" + (1000 + (int) (Math.random() * 9000));
                }
                if (email.isEmpty()) {
                    String safeSlug = stuId.toLowerCase(Locale.US).replaceAll("[^a-z0-9._-]", "");
                    if (safeSlug.isEmpty()) safeSlug = "student" + System.currentTimeMillis();
                    email = safeSlug + "@university.edu";
                }
                if (name.isEmpty()) {
                    name = !stuId.isEmpty() ? ("Student " + stuId) : email.split("@")[0];
                }
                if (password.length() < 8) {
                    etPass.setError("Password ត្រូវមានយ៉ាងតិច 8 តួអក្សរ!");
                    return;
                }
                if (!password.equals(confirm)) {
                    etPassConfirm.setError("Password ទាំងពីរមិនដូចគ្នាទេ!");
                    return;
                }

                positive.setEnabled(false);
                positive.setText("កំពុងចុះឈ្មោះ...");

                try {
                    JSONObject body = new JSONObject();
                    body.put("name", name);
                    body.put("email", email);
                    if (!stuId.isEmpty()) {
                        body.put("student_id", stuId);
                    }
                    body.put("password", password);
                    body.put("password_confirmation", confirm);
                    body.put("device_name", Build.MODEL != null ? Build.MODEL : "android-student");

                    final String loginIdentifier = !stuId.isEmpty() ? stuId : email;

                    ApiClient.post(MainActivity.this, "/register", body, new ApiClient.ApiCallback() {
                        @Override
                        public void onSuccess(String rawBody, int statusCode) {
                            dialog.dismiss();
                            try {
                                JSONObject resp = new JSONObject(rawBody);
                                String token = resp.optString("token", "");
                                JSONObject user = resp.optJSONObject("user");
                                ApiClient.saveUserSession(MainActivity.this, user, token, rememberMe);
                                getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE)
                                        .edit()
                                        .putString("savedLoginInput", loginIdentifier)
                                        .apply();

                                Toast.makeText(
                                        MainActivity.this,
                                        "ចុះឈ្មោះជោគជ័យ! គណនីអាចប្រើបានទាំងលើ App និង Website ✅",
                                        Toast.LENGTH_LONG
                                ).show();
                                startActivity(new Intent(MainActivity.this, HomeActivity.class));
                                finish();
                            } catch (Exception e) {
                                Toast.makeText(MainActivity.this, e.getMessage(), Toast.LENGTH_LONG).show();
                            }
                        }

                        @Override
                        public void onError(String message, int statusCode) {
                            positive.setEnabled(true);
                            positive.setText("ចុះឈ្មោះ (Register)");
                            Toast.makeText(MainActivity.this, message, Toast.LENGTH_LONG).show();
                        }
                    });
                } catch (Exception e) {
                    positive.setEnabled(true);
                    positive.setText("ចុះឈ្មោះ (Register)");
                    Toast.makeText(MainActivity.this, e.getMessage(), Toast.LENGTH_SHORT).show();
                }
            });
        });

        dialog.show();
    }

    private void setAppLocale(String languageCode) {
        Locale locale = new Locale(languageCode);
        Locale.setDefault(locale);
        Configuration config = new Configuration();
        config.setLocale(locale);
        getResources().updateConfiguration(config, getResources().getDisplayMetrics());
        recreate();
    }
}
