package com.example.campuscafeteria;

import android.app.AlertDialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.res.ColorStateList;
import android.content.res.Configuration;
import android.graphics.Color;
import android.graphics.Typeface;
import android.net.Uri;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.provider.MediaStore;
import android.text.Editable;
import android.text.InputType;
import android.text.TextWatcher;
import android.view.Gravity;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.Button;
import android.widget.EditText;
import android.widget.FrameLayout;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.RadioButton;
import android.widget.RadioGroup;
import android.widget.RelativeLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import android.widget.Toast;

import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.RecyclerView;
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout;
import androidx.viewpager2.widget.ViewPager2;

import com.google.android.material.tabs.TabLayout;
import com.google.android.material.tabs.TabLayoutMediator;

import org.json.JSONArray;
import org.json.JSONObject;

import java.text.SimpleDateFormat;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.Collections;
import java.util.Date;
import java.util.List;
import java.util.Locale;

public class HomeActivity extends AppCompatActivity {

    private static final int LAYOUT_TRACKING = -101;
    private static final int LAYOUT_DETAIL = -102;
    private static final int LAYOUT_STAFF = -103;
    private static final int LAYOUT_MANAGE_MENU = -104;

    private TextView tvWelcome, tvWelcomeSubtitle, tvNavCartBadge, tvHeaderTitleCenter;
    private EditText searchFood;
    private RelativeLayout btnNotifications;
    private View notifBadge, cvProfileHeader;
    private FrameLayout contentFrame;
    private SwipeRefreshLayout swipeRefresh;
    private RelativeLayout headerBar, navCart;
    private LinearLayout navHome, navMenu, navOrders, navProfile;
    private TextView textHome, textMenu, textCart, textOrders, textProfile;
    private TextView iconHome, iconMenu, iconCart, iconOrders, iconProfile;
    private LayoutInflater inflater;

    private DatabaseHelper dbHelper;

    // Live State
    private final List<FoodItem> allFood = new ArrayList<>();
    private final List<BannerItem> banners = new ArrayList<>();
    private final List<CartItem> cartItems = new ArrayList<>();
    private final List<NotificationItem> notifications = new ArrayList<>();
    private final List<OrderModel> orderHistory = new ArrayList<>();
    private final List<OrderModel> staffOrders = new ArrayList<>();

    private int staffCompletedPaidCount = 0;
    private int staffTotalRevenueKhr = 0;
    private String staffFormattedRevenueUsd = "$0.00";

    private int cartCount = 0;
    private String selectedServiceMode = "dine_in";
    private String currentCategory = "All";
    private String currentSearchQuery = "";
    private int selectedRating = 0;
    private boolean showOnlyPopular = false;
    private String currentSortMode = "None"; // "None", "Price", "Rating"

    private int lastLoadedLayoutId = -1;
    private boolean isShowingNotifications = false;
    private FoodItem activeDetailFood = null;
    private OrderModel activeTrackedOrder = null;

    // Timers for Banner Carousel & Live Order Tracking Polling
    private final Handler bannerHandler = new Handler(Looper.getMainLooper());
    private Runnable bannerRunnable;
    private final Handler trackingPollHandler = new Handler(Looper.getMainLooper());
    private Runnable trackingPollRunnable;

    // Image Picker Launcher for Profile Photo (syncs directly to POST /api/v1/me/avatar)
    private final ActivityResultLauncher<Intent> imagePickerLauncher = registerForActivityResult(
            new ActivityResultContracts.StartActivityForResult(),
            result -> {
                if (result.getResultCode() == RESULT_OK && result.getData() != null) {
                    Uri selectedUri = result.getData().getData();
                    if (selectedUri != null) {
                        try {
                            getContentResolver().takePersistableUriPermission(selectedUri, Intent.FLAG_GRANT_READ_URI_PERMISSION);
                        } catch (Exception ignored) {}

                        getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE).edit()
                                .putString("userAvatarUri", selectedUri.toString())
                                .apply();

                        refreshWelcomeText();
                        View currentFrameView = contentFrame.getChildAt(0);
                        if (currentFrameView != null && lastLoadedLayoutId == R.layout.layout_profile_content) {
                            ImageView ivLarge = currentFrameView.findViewById(R.id.ivProfileLarge);
                            loadProfileImageInto(ivLarge, getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE));
                        }

                        if (ApiClient.hasToken(this)) {
                            Toast.makeText(this, "កំពុងបង្ហោះរូបភាព Profile ទៅប្រព័ន្ធ...", Toast.LENGTH_SHORT).show();
                            ApiClient.uploadImageUri(this, "/me/avatar", "avatar", selectedUri, new ApiClient.ApiCallback() {
                                @Override
                                public void onSuccess(String rawBody, int statusCode) {
                                    try {
                                        JSONObject resp = new JSONObject(rawBody);
                                        JSONObject user = resp.optJSONObject("user");
                                        if (user != null) {
                                            ApiClient.saveUserSession(HomeActivity.this, user, null, null);
                                        }
                                        refreshWelcomeText();
                                        if (lastLoadedLayoutId == R.layout.layout_profile_content) {
                                            loadProfileContent();
                                        }
                                        Toast.makeText(HomeActivity.this, "ប្តូររូបភាព Profile លើប្រព័ន្ធជោគជ័យ! 📸", Toast.LENGTH_SHORT).show();
                                    } catch (Exception ignored) {}
                                }

                                @Override
                                public void onError(String message, int statusCode) {
                                    Toast.makeText(HomeActivity.this, "រក្សាទុកក្នុងទូរស័ព្ទ (" + message + ")", Toast.LENGTH_SHORT).show();
                                }
                            });
                        } else {
                            Toast.makeText(this, "ប្តូររូបភាព Profile ជោគជ័យ! 📸", Toast.LENGTH_SHORT).show();
                        }
                    }
                }
            }
    );

    // Models
    public static class FoodItem {
        public String id;
        public int serverId;
        public String nameKh;
        public String nameEn;
        public String description;
        public int price; // KHR integer for display consistency
        public int priceCents; // Canonical minor-unit USD cents matching Laravel
        public double priceUsd;
        public String formattedUsd;
        public String category; // "Main", "Drinks", "Snacks"
        public String rawCategoryName;
        public String counterName;
        public float rating;
        public int ratingCount;
        public boolean isFavorite = false;
        public int imageResId;
        public String imageUrl;
        public int stock;
        public boolean isAvailable;

        public FoodItem(
                String id,
                int serverId,
                String nameKh,
                String subtitle,
                String description,
                int priceKhr,
                int priceCents,
                double priceUsd,
                String mobileCategory,
                String rawCategoryName,
                String counterName,
                float rating,
                int ratingCount,
                int imageResId,
                String imageUrl,
                boolean isAvailable,
                boolean isFavorite
        ) {
            this.id = id;
            this.serverId = serverId;
            this.nameKh = nameKh;
            this.nameEn = subtitle;
            this.description = description;
            this.price = priceKhr;
            this.priceCents = priceCents;
            this.priceUsd = priceUsd;
            this.formattedUsd = String.format(Locale.US, "$%.2f", priceUsd);
            this.category = mobileCategory;
            this.rawCategoryName = rawCategoryName;
            this.counterName = counterName;
            this.rating = rating;
            this.ratingCount = Math.max(1, ratingCount);
            this.imageResId = imageResId;
            this.imageUrl = imageUrl;
            this.isAvailable = isAvailable;
            this.stock = isAvailable ? 50 : 0;
            this.isFavorite = isFavorite;
        }
    }

    public static class CartItem {
        public String id;
        public int menuItemId;
        public String name;
        public int price; // KHR
        public int priceCents;
        public double priceUsd;
        public int quantity;
        public String imageUrl;

        public CartItem(String id, String name, int price) {
            this.id = id;
            this.name = name;
            this.price = price;
            this.quantity = 1;
            try {
                this.menuItemId = Integer.parseInt(id);
            } catch (Exception e) {
                this.menuItemId = 0;
            }
        }
    }

    public static class NotificationItem {
        public String id;
        public String title;
        public String message;
        public String time;
        public boolean isRead;
        public String type; // "Promo", "Order", "Info"
        public boolean isAnnouncement;

        public NotificationItem(String id, String title, String message, String time, String type, boolean isRead, boolean isAnnouncement) {
            this.id = id;
            this.title = title;
            this.message = message;
            this.time = time;
            this.type = type;
            this.isRead = isRead;
            this.isAnnouncement = isAnnouncement;
        }
    }

    public static class OrderModel {
        public String id; // Reference No e.g. ORD-XXXX
        public int serverId; // Database primary key id
        public String date;
        public String status; // "Pending", "Preparing", "Ready", "Completed", "Cancelled"
        public String itemsSummary;
        public int total; // KHR
        public double totalUsd;
        public List<CartItem> items;
        public String paymentStatus;
        public boolean isPaid;
        public boolean isCashDue;
        public boolean isAwaitingPayment;
        public String paymentMethod;
        public String studentId;
        public String customerName;
        public String pickupTime;
        public String pickupCode;
        public String counterName;
        public int ordersAhead;
        public int estimatedWaitMins;
        public boolean canCancel;
        public JSONObject paymentDetail;

        public OrderModel(
                String id,
                String date,
                String status,
                String itemsSummary,
                int total,
                List<CartItem> items,
                String paymentStatus,
                String paymentMethod,
                String studentId,
                String pickupTime
        ) {
            this.id = id;
            this.date = date;
            this.status = status;
            this.itemsSummary = itemsSummary;
            this.total = total;
            this.items = items;
            this.paymentStatus = paymentStatus != null ? paymentStatus : "មិនទាន់បង់";
            this.paymentMethod = paymentMethod != null ? paymentMethod : "Cash";
            this.studentId = studentId != null ? studentId : "Guest";
            this.pickupTime = pickupTime != null && !pickupTime.isEmpty() ? pickupTime : "ASAP";
            this.counterName = "Main Counter";
            this.pickupCode = "#" + id;
        }
    }

    public static class BannerItem {
        public String tag;
        public String title;
        public String desc;
        public int imageResId;
        public String imageUrl;
        public FoodItem targetFood;

        public BannerItem(String tag, String title, String desc, int imageResId, String imageUrl, FoodItem targetFood) {
            this.tag = tag;
            this.title = title;
            this.desc = desc;
            this.imageResId = imageResId;
            this.imageUrl = imageUrl;
            this.targetFood = targetFood;
        }
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_home);
        inflater = LayoutInflater.from(this);
        dbHelper = new DatabaseHelper(this);

        headerBar = findViewById(R.id.headerBar);
        tvWelcome = findViewById(R.id.tvWelcomeText);
        tvWelcomeSubtitle = findViewById(R.id.tvWelcomeSubtitle);
        tvHeaderTitleCenter = findViewById(R.id.tvHeaderTitleCenter);
        btnNotifications = findViewById(R.id.btnNotifications);
        notifBadge = findViewById(R.id.notifBadgeText);
        cvProfileHeader = findViewById(R.id.cvProfileHeader);
        contentFrame = findViewById(R.id.contentFrame);
        swipeRefresh = findViewById(R.id.swipeRefresh);

        swipeRefresh.setOutlineProvider(new android.view.ViewOutlineProvider() {
            @Override
            public void getOutline(View view, android.graphics.Outline outline) {
                float radius = 32 * getResources().getDisplayMetrics().density;
                outline.setRoundRect(0, 0, view.getWidth(), view.getHeight() + (int) radius, radius);
            }
        });
        swipeRefresh.setClipToOutline(true);

        navHome = findViewById(R.id.navHome);
        navMenu = findViewById(R.id.navMenu);
        navCart = findViewById(R.id.navCart);
        navOrders = findViewById(R.id.navOrders);
        navProfile = findViewById(R.id.navProfile);

        textHome = findViewById(R.id.textHome);
        textMenu = findViewById(R.id.textMenu);
        textCart = findViewById(R.id.textCart);
        textOrders = findViewById(R.id.textOrders);
        textProfile = findViewById(R.id.textProfile);

        iconHome = findViewById(R.id.iconHome);
        iconMenu = findViewById(R.id.iconMenu);
        iconCart = findViewById(R.id.iconCart);
        iconOrders = findViewById(R.id.iconOrders);
        iconProfile = findViewById(R.id.iconProfile);

        tvNavCartBadge = findViewById(R.id.tvNavCartBadge);

        loadCachedData();
        restoreCartFromPrefs();
        refreshWelcomeText();

        swipeRefresh.setColorSchemeColors(Color.parseColor("#F37A20"));
        swipeRefresh.setOnRefreshListener(() -> syncAllFromServer(true));

        loadHomeContent();
        updateNavUI(navHome);
        updateNotifBadge();

        // Live sync with Laravel Website & System immediately on open
        syncAllFromServer(false);

        navHome.setOnClickListener(v -> {
            stopTrackingPoll();
            isShowingNotifications = false;
            currentCategory = "All";
            currentSearchQuery = "";
            showOnlyPopular = false;
            loadHomeContent();
            updateNavUI(navHome);
        });
        navMenu.setOnClickListener(v -> {
            stopTrackingPoll();
            isShowingNotifications = false;
            currentCategory = "All";
            currentSearchQuery = "";
            showOnlyPopular = false;
            currentSortMode = "None";
            loadExploreMenuContent();
            updateNavUI(navMenu);
        });
        navCart.setOnClickListener(v -> {
            stopTrackingPoll();
            isShowingNotifications = false;
            loadCartContent();
            updateNavUI(navCart);
        });
        navOrders.setOnClickListener(v -> {
            stopTrackingPoll();
            isShowingNotifications = false;
            loadOrdersContent();
            updateNavUI(navOrders);
            fetchOrdersFromServer(false);
        });
        navProfile.setOnClickListener(v -> {
            stopTrackingPoll();
            isShowingNotifications = false;
            loadProfileContent();
            updateNavUI(navProfile);
            fetchProfileFromServer();
        });

        btnNotifications.setOnClickListener(v -> {
            stopTrackingPoll();
            if (isShowingNotifications) {
                goBackToPrevious();
            } else {
                loadNotificationsContent();
                fetchNotificationsFromServer();
            }
        });
    }

    @Override
    protected void onPause() {
        super.onPause();
        stopBannerCycle();
        stopTrackingPoll();
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (lastLoadedLayoutId == LAYOUT_TRACKING && activeTrackedOrder != null && activeTrackedOrder.serverId > 0) {
            startTrackingPoll(activeTrackedOrder.serverId);
        }
    }

    private void loadCachedData() {
        orderHistory.clear();
        if (dbHelper != null && ApiClient.hasToken(this)) {
            List<OrderModel> saved = dbHelper.getAllOrders();
            if (saved != null) {
                orderHistory.addAll(saved);
            }
        }
    }

    // ─── Persistent Cart (per Student Account) ────────────────────────────────

    private String cartPrefKey() {
        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        int uid = pref.getInt("userId", 0);
        return "cart_json_user_" + uid;
    }

    private void saveCartToPrefs() {
        try {
            JSONArray arr = new JSONArray();
            for (CartItem ci : cartItems) {
                JSONObject o = new JSONObject();
                o.put("id", ci.id);
                o.put("menuItemId", ci.menuItemId);
                o.put("name", ci.name);
                o.put("price", ci.price);
                o.put("priceCents", ci.priceCents);
                o.put("priceUsd", ci.priceUsd);
                o.put("quantity", ci.quantity);
                if (ci.imageUrl != null) o.put("imageUrl", ci.imageUrl);
                arr.put(o);
            }
            getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE)
                    .edit()
                    .putString(cartPrefKey(), arr.toString())
                    .apply();
        } catch (Exception ignored) {}
    }

    private void restoreCartFromPrefs() {
        cartItems.clear();
        cartCount = 0;
        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        if (!pref.getBoolean("isLoggedIn", false)) {
            updateCartBadge();
            return;
        }
        String raw = pref.getString(cartPrefKey(), "[]");
        try {
            JSONArray arr = new JSONArray(raw);
            for (int i = 0; i < arr.length(); i++) {
                JSONObject o = arr.getJSONObject(i);
                CartItem ci = new CartItem(o.optString("id"), o.optString("name"), o.optInt("price"));
                ci.menuItemId = o.optInt("menuItemId", ci.menuItemId);
                ci.priceCents = o.optInt("priceCents", 0);
                ci.priceUsd = o.optDouble("priceUsd", 0);
                ci.quantity = Math.max(1, o.optInt("quantity", 1));
                ci.imageUrl = o.optString("imageUrl", null);
                cartItems.add(ci);
                cartCount += ci.quantity;
            }
        } catch (Exception ignored) {}
        updateCartBadge();
    }

    // ─── Live Server Synchronization ──────────────────────────────────────────

    private void syncAllFromServer(boolean userInitiated) {
        fetchMenuFromServer(userInitiated);
        if (ApiClient.hasToken(this)) {
            fetchProfileFromServer();
            fetchOrdersFromServer(false);
            fetchNotificationsFromServer();
        } else {
            fetchAnnouncementsPublic();
        }
    }

    private void fetchProfileFromServer() {
        if (!ApiClient.hasToken(this)) return;
        ApiClient.get(this, "/me", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                try {
                    JSONObject user = new JSONObject(rawBody);
                    ApiClient.saveUserSession(HomeActivity.this, user, null, null);
                    refreshWelcomeText();
                    if (lastLoadedLayoutId == R.layout.layout_profile_content) {
                        loadProfileContent();
                    }
                } catch (Exception ignored) {}
            }

            @Override
            public void onError(String message, int statusCode) {
                if (statusCode == 401) {
                    handleUnauthorizedSession();
                }
            }
        });
    }

    private void fetchMenuFromServer(boolean userInitiated) {
        ApiClient.get(this, "/menu?include_unavailable=1", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                swipeRefresh.setRefreshing(false);
                try {
                    JSONArray arr = new JSONArray(rawBody);
                    allFood.clear();
                    for (int i = 0; i < arr.length(); i++) {
                        JSONObject obj = arr.getJSONObject(i);
                        allFood.add(parseFoodItem(obj));
                    }
                    rebuildBannersFromFood(null);
                    fetchAnnouncementsForBanners();
                    refreshCurrentMenuViews();
                    if (userInitiated) {
                        Toast.makeText(HomeActivity.this, "បានធ្វើបច្ចុប្បន្នភាពទិន្នន័យពីប្រព័ន្ធ ✅", Toast.LENGTH_SHORT).show();
                    }
                } catch (Exception e) {
                    if (userInitiated) {
                        Toast.makeText(HomeActivity.this, "បញ្ហាទិន្នន័យមុខម្ហូប៖ " + e.getMessage(), Toast.LENGTH_SHORT).show();
                    }
                }
            }

            @Override
            public void onError(String message, int statusCode) {
                swipeRefresh.setRefreshing(false);
                if (userInitiated) {
                    Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                }
            }
        });
    }

    private FoodItem parseFoodItem(JSONObject obj) {
        int serverId = obj.optInt("id");
        String name = obj.optString("name", "Dish");
        String counterName = obj.optString("counter_name", "Main Counter");
        String categoryName = obj.optString("category_name", "Main");
        String mobileCategory = obj.optString("mobile_category", "Main");
        String desc = obj.isNull("description") ? "" : obj.optString("description", "");
        int priceCents = obj.optInt("price_cents", (int) Math.round(obj.optDouble("price", 0)));
        double priceUsd = obj.optDouble("price_usd", priceCents / 100.0);
        int priceKhr = obj.optInt("price_khr", (int) Math.round(priceUsd * 4100));
        float rating = (float) obj.optDouble("rating_avg_float", 4.6);
        int ratingCount = obj.optInt("rating_count_int", 1);
        boolean isAvail = obj.optBoolean("is_available", true);
        boolean isFav = obj.optBoolean("is_favorite", false);
        String imageUrl = obj.isNull("resolved_image_url") ? null : obj.optString("resolved_image_url", null);
        int fallbackRes = ImageLoader.resolveFallbackDrawable(this, name, mobileCategory);

        String subtitle = counterName + " • " + String.format(Locale.US, "$%.2f", priceUsd)
                + (isAvail ? "" : " • អស់ពីស្តុក");

        return new FoodItem(
                String.valueOf(serverId),
                serverId,
                name,
                subtitle,
                desc,
                priceKhr,
                priceCents,
                priceUsd,
                mobileCategory,
                categoryName,
                counterName,
                rating,
                ratingCount,
                fallbackRes,
                imageUrl,
                isAvail,
                isFav
        );
    }

    private void fetchAnnouncementsForBanners() {
        ApiClient.get(this, "/announcements", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                try {
                    JSONObject obj = new JSONObject(rawBody);
                    rebuildBannersFromFood(obj);
                    View currentView = contentFrame.getChildAt(0);
                    if (currentView != null && lastLoadedLayoutId == R.layout.layout_home_content) {
                        initMenuBanner(currentView);
                    }
                } catch (Exception ignored) {}
            }

            @Override
            public void onError(String message, int statusCode) {}
        });
    }

    private void fetchAnnouncementsPublic() {
        ApiClient.get(this, "/announcements", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                try {
                    JSONObject obj = new JSONObject(rawBody);
                    notifications.clear();
                    JSONArray ann = obj.optJSONArray("announcements");
                    if (ann != null) {
                        for (int i = 0; i < ann.length(); i++) {
                            JSONObject a = ann.getJSONObject(i);
                            notifications.add(new NotificationItem(
                                    "ann_" + a.optInt("id"),
                                    "📢 " + a.optString("title", "Campus Notice"),
                                    a.optString("body", ""),
                                    a.optString("published_at_human", "Today"),
                                    "Promo",
                                    false,
                                    true
                            ));
                        }
                    }
                    updateNotifBadge();
                } catch (Exception ignored) {}
            }

            @Override
            public void onError(String message, int statusCode) {}
        });
    }

    private void rebuildBannersFromFood(JSONObject announcementsPayload) {
        banners.clear();
        FoodItem firstFood = allFood.isEmpty() ? null : allFood.get(0);

        if (announcementsPayload != null) {
            JSONArray ann = announcementsPayload.optJSONArray("announcements");
            if (ann != null) {
                for (int i = 0; i < Math.min(2, ann.length()); i++) {
                    JSONObject a = ann.optJSONObject(i);
                    if (a != null) {
                        FoodItem target = !allFood.isEmpty() ? allFood.get(i % allFood.size()) : null;
                        banners.add(new BannerItem(
                                a.optString("category_label", "CAMPUS NOTICE").toUpperCase(Locale.US),
                                a.optString("title", "CampusBite Highlight"),
                                a.optString("body", ""),
                                target != null ? target.imageResId : getResId("img_pork_rice"),
                                target != null ? target.imageUrl : null,
                                target
                        ));
                    }
                }
            }
            JSONArray promos = announcementsPayload.optJSONArray("promo_codes");
            if (promos != null && promos.length() > 0) {
                JSONObject p = promos.optJSONObject(0);
                if (p != null) {
                    banners.add(new BannerItem(
                            "PROMO CODE: " + p.optString("code", "DEAL"),
                            "Use Code " + p.optString("code", "") + " 🎉",
                            p.optString("description", "Special campus discount available at checkout!"),
                            firstFood != null ? firstFood.imageResId : getResId("img_green_tea"),
                            firstFood != null ? firstFood.imageUrl : null,
                            firstFood
                    ));
                }
            }
        }

        List<FoodItem> topRated = new ArrayList<>(allFood);
        Collections.sort(topRated, (a, b) -> Float.compare(b.rating, a.rating));
        for (int i = 0; i < topRated.size() && banners.size() < 4; i++) {
            FoodItem f = topRated.get(i);
            if (!f.isAvailable) continue;
            banners.add(new BannerItem(
                    f.counterName.toUpperCase(Locale.US),
                    f.nameKh,
                    (f.description != null && !f.description.isEmpty()) ? f.description : ("Freshly prepared at " + f.counterName),
                    f.imageResId,
                    f.imageUrl,
                    f
            ));
        }
    }

    private void fetchOrdersFromServer(boolean refreshOrdersScreenIfActive) {
        if (!ApiClient.hasToken(this)) return;
        ApiClient.get(this, "/orders", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                try {
                    JSONArray arr = new JSONArray(rawBody);
                    orderHistory.clear();
                    for (int i = 0; i < arr.length(); i++) {
                        orderHistory.add(parseOrderModel(arr.getJSONObject(i)));
                    }
                    if (dbHelper != null) {
                        dbHelper.replaceAllOrders(orderHistory);
                    }
                    if (refreshOrdersScreenIfActive || lastLoadedLayoutId == R.layout.layout_orders_content) {
                        loadOrdersContent();
                    } else if (lastLoadedLayoutId == R.layout.layout_profile_content) {
                        View v = contentFrame.getChildAt(0);
                        if (v != null) calculateProfileStats(v);
                    }
                } catch (Exception ignored) {}
            }

            @Override
            public void onError(String message, int statusCode) {
                if (statusCode == 401) handleUnauthorizedSession();
            }
        });
    }

    private OrderModel parseOrderModel(JSONObject obj) {
        int serverId = obj.optInt("id", 0);
        String refNo = obj.optString("reference_no", String.valueOf(serverId));
        String date = obj.optString("created_at_formatted", obj.optString("created_at_human", "Today"));
        String status = obj.optString("mobile_status", "Pending");
        String summary = obj.optString("items_summary", "");
        int totalKhr = obj.optInt("total_khr", 0);
        double totalUsd = obj.optDouble("total_usd", obj.optInt("total_cents", 0) / 100.0);
        boolean isPaid = obj.optBoolean("is_paid", false);
        boolean isCashDue = obj.optBoolean("is_cash_due", false);
        boolean isAwaiting = obj.optBoolean("is_awaiting_payment", false);
        String payStatusLabel = isPaid
                ? "បានបង់ប្រាក់"
                : (isAwaiting ? "រង់ចាំបង់ KHQR" : "មិនទាន់បង់");
        String payMethod = obj.optString("payment_method_label", obj.optString("payment_method", "Cash"));
        String studentId = obj.optString("student_id", "Student");
        String pickupSlot = obj.optString("pickup_slot_label", "ASAP");
        String notes = obj.isNull("notes") ? "" : obj.optString("notes", "");
        if (notes.contains("Pickup:")) {
            int idx = notes.indexOf("Pickup:");
            pickupSlot = notes.substring(idx + 7).trim();
        }

        List<CartItem> items = new ArrayList<>();
        JSONArray itemsArr = obj.optJSONArray("items");
        if (itemsArr != null) {
            for (int j = 0; j < itemsArr.length(); j++) {
                JSONObject io = itemsArr.optJSONObject(j);
                if (io == null) continue;
                String foodId = String.valueOf(io.optInt("menu_item_id", 0));
                String foodName = io.optString("name", "Dish");
                int itemKhr = io.optInt("price_khr", 0);
                CartItem ci = new CartItem(foodId, foodName, itemKhr);
                ci.menuItemId = io.optInt("menu_item_id", 0);
                ci.priceCents = io.optInt("price_cents", 0);
                ci.priceUsd = io.optDouble("price_usd", 0);
                ci.quantity = Math.max(1, io.optInt("quantity", 1));
                ci.imageUrl = io.isNull("resolved_image_url") ? null : io.optString("resolved_image_url", null);
                items.add(ci);
            }
        }

        OrderModel model = new OrderModel(
                refNo,
                date,
                status,
                summary,
                totalKhr,
                items,
                payStatusLabel,
                payMethod,
                studentId,
                pickupSlot
        );
        model.serverId = serverId;
        model.totalUsd = totalUsd;
        model.isPaid = isPaid;
        model.isCashDue = isCashDue;
        model.isAwaitingPayment = isAwaiting;
        model.customerName = obj.optString("customer_name", studentId);
        model.pickupCode = obj.optString("pickup_code", refNo);
        model.counterName = obj.optString("counter_name", "Main Counter");
        model.ordersAhead = obj.optInt("orders_ahead", 0);
        model.estimatedWaitMins = obj.optInt("estimated_wait_mins", 0);
        model.canCancel = obj.optBoolean("can_cancel", false);
        model.paymentDetail = obj.optJSONObject("payment_detail");
        return model;
    }

    private void fetchNotificationsFromServer() {
        if (!ApiClient.hasToken(this)) return;
        ApiClient.get(this, "/notifications", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                try {
                    JSONObject obj = new JSONObject(rawBody);
                    notifications.clear();

                    JSONArray notifArr = obj.optJSONArray("notifications");
                    if (notifArr != null) {
                        for (int i = 0; i < notifArr.length(); i++) {
                            JSONObject n = notifArr.getJSONObject(i);
                            notifications.add(new NotificationItem(
                                    n.optString("id"),
                                    n.optString("title", "Update"),
                                    n.optString("message", ""),
                                    n.optString("created_at_human", "Just now"),
                                    n.optString("mobile_type", "Info"),
                                    n.optBoolean("is_read", false),
                                    false
                            ));
                        }
                    }

                    JSONArray annArr = obj.optJSONArray("announcements");
                    if (annArr != null) {
                        for (int i = 0; i < annArr.length(); i++) {
                            JSONObject a = annArr.getJSONObject(i);
                            notifications.add(new NotificationItem(
                                    "ann_" + a.optInt("id"),
                                    "📢 " + a.optString("title", "Announcement"),
                                    a.optString("body", ""),
                                    a.optString("published_at_human", "Today"),
                                    "Promo",
                                    true,
                                    true
                            ));
                        }
                    }

                    updateNotifBadge();
                    if (isShowingNotifications) {
                        renderNotificationsView();
                    }
                } catch (Exception ignored) {}
            }

            @Override
            public void onError(String message, int statusCode) {}
        });
    }

    private void refreshCurrentMenuViews() {
        View currentView = contentFrame.getChildAt(0);
        if (currentView == null) return;
        if (lastLoadedLayoutId == R.layout.layout_home_content) {
            displayFilteredFood(currentView);
            displayPopularFood(currentView);
            initMenuBanner(currentView);
        } else if (lastLoadedLayoutId == R.layout.layout_menu_content) {
            displayFullMenuList(currentView);
        } else if (lastLoadedLayoutId == LAYOUT_MANAGE_MENU) {
            renderManageMenuList(currentView);
        }
    }

    private void handleUnauthorizedSession() {
        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        pref.edit().putBoolean("isLoggedIn", false).remove("authToken").apply();
        Toast.makeText(this, "សូម Login ម្តងទៀតដើម្បីបន្ត!", Toast.LENGTH_SHORT).show();
        startActivity(new Intent(this, MainActivity.class));
        finish();
    }

    private void signOutUser() {
        stopTrackingPoll();
        if (ApiClient.hasToken(this)) {
            ApiClient.post(this, "/logout", new JSONObject(), null);
        }
        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        boolean remember = pref.getBoolean("isRemembered", false);
        String savedLogin = pref.getString("savedLoginInput", "");
        String savedServer = pref.getString("apiBaseUrl", null);
        boolean pinned = pref.getBoolean("apiBaseUrlPinned", false);

        pref.edit().clear().apply();
        SharedPreferences.Editor restore = pref.edit();
        restore.putBoolean("isRemembered", remember);
        if (remember) restore.putString("savedLoginInput", savedLogin);
        if (savedServer != null) {
            restore.putString("apiBaseUrl", savedServer);
            restore.putBoolean("apiBaseUrlPinned", pinned);
        }
        restore.apply();

        if (dbHelper != null) dbHelper.clearAll();
        startActivity(new Intent(this, MainActivity.class));
        finish();
    }

    // ─── Search, Categories & Home / Explore Menu ─────────────────────────────

    private void toggleStickySearch(boolean visible, String hint, boolean showSort) {
        LinearLayout container = findViewById(R.id.stickySearchContainer);
        if (container == null) return;

        container.removeAllViews();
        if (!visible) {
            container.setVisibility(View.GONE);
            return;
        }

        container.setVisibility(View.VISIBLE);
        inflater.inflate(R.layout.layout_sticky_search, container, true);

        searchFood = container.findViewById(R.id.searchFood);
        if (searchFood != null) {
            searchFood.setHint(hint);
            searchFood.setText(currentSearchQuery);
            searchFood.addTextChangedListener(new TextWatcher() {
                @Override public void beforeTextChanged(CharSequence s, int start, int count, int after) {}
                @Override public void onTextChanged(CharSequence s, int start, int before, int count) {
                    currentSearchQuery = s.toString();
                    View currentView = contentFrame.getChildAt(0);
                    if (currentView != null) {
                        if (lastLoadedLayoutId == R.layout.layout_home_content) {
                            displayFilteredFood(currentView);
                            displayPopularFood(currentView);
                        } else if (lastLoadedLayoutId == R.layout.layout_menu_content) {
                            displayFullMenuList(currentView);
                        }
                    }
                }
                @Override public void afterTextChanged(Editable s) {}
            });
        }

        View catScroll = container.findViewById(R.id.stickyCategoryScroll);
        if (catScroll != null) {
            catScroll.setVisibility(lastLoadedLayoutId == R.layout.layout_home_content ? View.GONE : View.VISIBLE);
        }

        TextView sAll = container.findViewById(R.id.stickyCatAll);
        TextView sMain = container.findViewById(R.id.stickyCatMain);
        TextView sDrinks = container.findViewById(R.id.stickyCatDrinks);
        TextView sSnacks = container.findViewById(R.id.stickyCatSnacks);
        TextView sFav = container.findViewById(R.id.stickyCatFav);

        View.OnClickListener catClick = v -> {
            String newCat;
            if (v == sMain) newCat = "Main";
            else if (v == sDrinks) newCat = "Drinks";
            else if (v == sSnacks) newCat = "Snacks";
            else if (v == sFav) newCat = "Fav";
            else newCat = "All";

            currentCategory = newCat;
            highlightStickyCategories(container);

            View currentView = contentFrame.getChildAt(0);
            if (currentView != null) {
                if (lastLoadedLayoutId == R.layout.layout_home_content) {
                    displayFilteredFood(currentView);
                    displayPopularFood(currentView);
                } else if (lastLoadedLayoutId == R.layout.layout_menu_content) {
                    displayFullMenuList(currentView);
                }
            }
        };

        if (sAll != null) sAll.setOnClickListener(catClick);
        if (sMain != null) sMain.setOnClickListener(catClick);
        if (sDrinks != null) sDrinks.setOnClickListener(catClick);
        if (sSnacks != null) sSnacks.setOnClickListener(catClick);
        if (sFav != null) sFav.setOnClickListener(catClick);

        highlightStickyCategories(container);

        View filterBtn = container.findViewById(R.id.filterBtn);
        if (filterBtn != null) {
            filterBtn.setOnClickListener(v -> {
                if ("None".equals(currentSortMode)) {
                    currentSortMode = "Price";
                    Toast.makeText(this, "តម្រៀបតាមតម្លៃទាបទៅខ្ពស់ (Sort: Price)", Toast.LENGTH_SHORT).show();
                } else if ("Price".equals(currentSortMode)) {
                    currentSortMode = "Rating";
                    Toast.makeText(this, "តម្រៀបតាមផ្កាយខ្ពស់បំផុត (Sort: Rating)", Toast.LENGTH_SHORT).show();
                } else {
                    currentSortMode = "None";
                    Toast.makeText(this, "បង្ហាញតាមលំនាំដើម (Sort: Default)", Toast.LENGTH_SHORT).show();
                }
                View currentView = contentFrame.getChildAt(0);
                if (currentView != null) {
                    if (lastLoadedLayoutId == R.layout.layout_menu_content) {
                        highlightSortBar(currentView, currentSortMode);
                        displayFullMenuList(currentView);
                    } else if (lastLoadedLayoutId == R.layout.layout_home_content) {
                        displayFilteredFood(currentView);
                    }
                }
            });
        }
    }

    private void highlightStickyCategories(View container) {
        if (container == null) return;
        TextView[] cats = {
                container.findViewById(R.id.stickyCatAll),
                container.findViewById(R.id.stickyCatMain),
                container.findViewById(R.id.stickyCatDrinks),
                container.findViewById(R.id.stickyCatSnacks),
                container.findViewById(R.id.stickyCatFav)
        };
        String[] catNames = {"All", "Main", "Drinks", "Snacks", "Fav"};

        for (int i = 0; i < cats.length; i++) {
            if (cats[i] == null) continue;
            boolean selected = catNames[i].equals(currentCategory);
            cats[i].setSelected(selected);
            cats[i].setTextColor(selected ? Color.WHITE : Color.parseColor("#555555"));
        }
    }

    private void loadHomeContent() {
        lastLoadedLayoutId = R.layout.layout_home_content;
        toggleMainHeader(true);
        updateHeaderConfig(null, true);
        toggleStickySearch(true, "ស្វែងរកអាហារ ភេសជ្ជៈ ឬស្តង់...", false);
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_home_content, contentFrame, false);
        contentFrame.addView(v);

        displayFilteredFood(v);
        displayPopularFood(v);
        initMenuBanner(v);

        View btnLunch = v.findViewById(R.id.catWrapperLunch);
        View btnDrinks = v.findViewById(R.id.catWrapperDrinks);
        View btnDesserts = v.findViewById(R.id.catWrapperDesserts);
        View btnSpecials = v.findViewById(R.id.catWrapperSpecials);
        View btnSeeAll = v.findViewById(R.id.catWrapperSeeAll);

        if (btnLunch != null) btnLunch.setOnClickListener(view -> { currentCategory = "Main"; loadExploreMenuContent(); updateNavUI(navMenu); });
        if (btnDrinks != null) btnDrinks.setOnClickListener(view -> { currentCategory = "Drinks"; loadExploreMenuContent(); updateNavUI(navMenu); });
        if (btnDesserts != null) btnDesserts.setOnClickListener(view -> { currentCategory = "Snacks"; loadExploreMenuContent(); updateNavUI(navMenu); });
        if (btnSpecials != null) btnSpecials.setOnClickListener(view -> { currentCategory = "Fav"; loadExploreMenuContent(); updateNavUI(navMenu); });
        if (btnSeeAll != null) btnSeeAll.setOnClickListener(view -> { currentCategory = "All"; loadExploreMenuContent(); updateNavUI(navMenu); });

        View seeRec = v.findViewById(R.id.tvSeeAllRecommended);
        if (seeRec != null) {
            seeRec.setOnClickListener(view -> {
                currentSearchQuery = "";
                showOnlyPopular = false;
                loadExploreMenuContent();
                updateNavUI(navMenu);
            });
        }
        View seePop = v.findViewById(R.id.tvSeeAllPopular);
        if (seePop != null) {
            seePop.setOnClickListener(view -> {
                currentSearchQuery = "";
                showOnlyPopular = true;
                loadExploreMenuContent();
                updateNavUI(navMenu);
            });
        }
    }

    private void loadExploreMenuContent() {
        lastLoadedLayoutId = R.layout.layout_menu_content;
        stopBannerCycle();
        toggleMainHeader(true);
        updateHeaderConfig("បញ្ជីមុខម្ហូប", false);
        toggleStickySearch(true, "ស្វែងរកមុខម្ហូប...", true);
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_menu_content, contentFrame, false);
        contentFrame.addView(v);

        TextView sp = v.findViewById(R.id.sortPriceSticky);
        TextView sr = v.findViewById(R.id.sortRatingSticky);
        if (sp != null) {
            sp.setOnClickListener(view -> {
                currentSortMode = "Price".equals(currentSortMode) ? "None" : "Price";
                highlightSortBar(v, currentSortMode);
                displayFullMenuList(v);
            });
        }
        if (sr != null) {
            sr.setOnClickListener(view -> {
                currentSortMode = "Rating".equals(currentSortMode) ? "None" : "Rating";
                highlightSortBar(v, currentSortMode);
                displayFullMenuList(v);
            });
        }

        highlightSortBar(v, currentSortMode);
        displayFullMenuList(v);
    }

    private void stopBannerCycle() {
        if (bannerRunnable != null) {
            bannerHandler.removeCallbacks(bannerRunnable);
        }
    }

    private void startBannerCycle(ViewPager2 viewPager) {
        stopBannerCycle();
        bannerRunnable = new Runnable() {
            @Override
            public void run() {
                if (banners.isEmpty()) return;
                int nextItem = (viewPager.getCurrentItem() + 1) % banners.size();
                viewPager.setCurrentItem(nextItem, true);
                bannerHandler.postDelayed(this, 4500);
            }
        };
        bannerHandler.postDelayed(bannerRunnable, 4500);
    }

    private void initMenuBanner(View v) {
        ViewPager2 viewPager = v.findViewById(R.id.bannerViewPagerHome);
        TabLayout tabLayout = v.findViewById(R.id.bannerIndicatorHome);

        if (viewPager != null && tabLayout != null && !banners.isEmpty()) {
            BannerAdapter adapter = new BannerAdapter(banners);
            viewPager.setAdapter(adapter);
            new TabLayoutMediator(tabLayout, viewPager, (tab, position) -> {}).attach();

            viewPager.registerOnPageChangeCallback(new ViewPager2.OnPageChangeCallback() {
                @Override
                public void onPageSelected(int position) {
                    super.onPageSelected(position);
                    if (bannerRunnable != null) {
                        bannerHandler.removeCallbacks(bannerRunnable);
                        bannerHandler.postDelayed(bannerRunnable, 4500);
                    }
                }
            });

            startBannerCycle(viewPager);
        }
    }

    private class BannerAdapter extends RecyclerView.Adapter<BannerAdapter.BannerViewHolder> {
        private final List<BannerItem> items;
        public BannerAdapter(List<BannerItem> items) { this.items = items; }

        @NonNull
        @Override
        public BannerViewHolder onCreateViewHolder(@NonNull ViewGroup parent, int viewType) {
            return new BannerViewHolder(inflater.inflate(R.layout.item_banner, parent, false));
        }

        @Override
        public void onBindViewHolder(@NonNull BannerViewHolder holder, int position) {
            BannerItem item = items.get(position);
            holder.title.setText(item.title);
            holder.desc.setText(item.desc);
            ImageLoader.load(holder.img, item.imageUrl, item.imageResId);

            View tag = holder.itemView.findViewById(R.id.tvBannerTag);
            if (tag instanceof TextView) {
                ((TextView) tag).setText(item.tag != null ? item.tag : "CAMPUSBITE");
            }

            View price = holder.itemView.findViewById(R.id.tvBannerPrice);
            if (price instanceof TextView && item.targetFood != null) {
                ((TextView) price).setText(ApiClient.formatKhr(item.targetFood.price));
            }

            holder.itemView.setOnClickListener(v -> {
                if (item.targetFood != null) {
                    loadFoodDetail(item.targetFood);
                }
            });
        }

        @Override
        public int getItemCount() { return items.size(); }

        class BannerViewHolder extends RecyclerView.ViewHolder {
            TextView title, desc;
            ImageView img;
            public BannerViewHolder(@NonNull View v) {
                super(v);
                title = v.findViewById(R.id.tvBannerTitle);
                desc = v.findViewById(R.id.tvBannerDesc);
                img = v.findViewById(R.id.ivBannerImg);
            }
        }
    }

    // ─── Profile, Staff Kitchen Queue & Manage Menu ───────────────────────────

    private void loadProfileContent() {
        toggleMainHeader(true);
        updateHeaderConfig("ព័ត៌មានផ្ទាល់ខ្លួន", false);
        toggleStickySearch(false, null, false);
        lastLoadedLayoutId = R.layout.layout_profile_content;
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_profile_content, contentFrame, false);
        contentFrame.addView(v);

        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        boolean isGuest = pref.getBoolean("isGuest", false);
        String studentId = pref.getString("studentId", "Unknown");
        String userName = pref.getString("userName", isGuest ? "Guest User" : "Student");
        String userRole = pref.getString("userRole", "USER");
        String walletUsd = pref.getString("formattedWalletBalance", "$0.00");
        int walletKhr = pref.getInt("walletBalanceKhr", 0);
        int bitePoints = pref.getInt("bitePoints", 0);

        TextView tvTitle = v.findViewById(R.id.tvProfileUserTitle);
        TextView tvSubtitle = v.findViewById(R.id.tvProfileSubtitle);
        ImageView ivProfile = v.findViewById(R.id.ivProfileLarge);

        tvTitle.setText(userName);

        if (isGuest) {
            tvSubtitle.setText("Browsing Mode (Guest) • ចុច Sign Out ដើម្បី Login");
        } else {
            tvSubtitle.setText("ID: " + studentId + " • 💳 Wallet: " + walletUsd + " (" + ApiClient.formatKhr(walletKhr) + ") • ⭐ " + bitePoints + " pts");
        }

        loadProfileImageInto(ivProfile, pref);
        calculateProfileStats(v);

        boolean isStaffOrAdmin = "ADMIN".equalsIgnoreCase(userRole) || "STAFF".equalsIgnoreCase(userRole);
        View staffSection = v.findViewById(R.id.llStaffSection);
        if (staffSection != null) {
            staffSection.setVisibility(isStaffOrAdmin ? View.VISIBLE : View.GONE);
        }

        Button btnQuickSwitch = v.findViewById(R.id.btnQuickSwitchRole);
        if (btnQuickSwitch != null) {
            if (isStaffOrAdmin) {
                btnQuickSwitch.setText("👨‍🍳 បើកផ្ទាំងផ្ទះបាយ (Open Kitchen Queue)");
                btnQuickSwitch.setOnClickListener(view -> loadStaffDashboard());
            } else {
                btnQuickSwitch.setText("⚙️ កំណត់ Server API & ពិនិត្យការភ្ជាប់");
                btnQuickSwitch.setOnClickListener(view -> ApiClient.showServerConfigDialog(this, () -> syncAllFromServer(true)));
            }
        }

        v.findViewById(R.id.btnEditName).setOnClickListener(view -> {
            if (checkUserLoggedIn()) showEditNameDialog(tvTitle);
        });
        ivProfile.setOnClickListener(view -> showPhotoOptionDialog(ivProfile));
        v.findViewById(R.id.btnEditPhoto).setOnClickListener(view -> showPhotoOptionDialog(ivProfile));

        v.findViewById(R.id.optMyOrders).setOnClickListener(view -> {
            loadOrdersContent();
            updateNavUI(navOrders);
        });
        v.findViewById(R.id.optStaffMode).setOnClickListener(view -> loadStaffDashboard());
        v.findViewById(R.id.optManageMenu).setOnClickListener(view -> loadManageMenuDashboard());
        v.findViewById(R.id.optSignOut).setOnClickListener(view -> signOutUser());

        v.findViewById(R.id.optLanguage).setOnClickListener(view -> {
            String[] opts = {
                    "🇰🇭 ភាសាខ្មែរ (Khmer)",
                    "🇬🇧 English",
                    "⚙️ កំណត់ Server API (" + ApiClient.getServerRoot(this) + ")"
            };
            new AlertDialog.Builder(this)
                    .setTitle("ការកំណត់ (Settings)")
                    .setItems(opts, (d, which) -> {
                        if (which == 0) applyLocale("km");
                        else if (which == 1) applyLocale("en");
                        else ApiClient.showServerConfigDialog(this, () -> syncAllFromServer(true));
                    })
                    .show();
        });
    }

    private void applyLocale(String lang) {
        Locale locale = new Locale(lang);
        Locale.setDefault(locale);
        Configuration config = new Configuration();
        config.setLocale(locale);
        getResources().updateConfiguration(config, getResources().getDisplayMetrics());
        recreate();
    }

    private void loadProfileImageInto(ImageView imageView, SharedPreferences pref) {
        if (imageView == null) return;
        String remoteUrl = pref.getString("remoteAvatarUrl", null);
        String avatarUriStr = pref.getString("userAvatarUri", null);
        int avatarRes = pref.getInt("userAvatar", android.R.drawable.ic_menu_camera);

        if (remoteUrl != null && !remoteUrl.isEmpty()) {
            ImageLoader.load(imageView, remoteUrl, avatarRes);
        } else if (avatarUriStr != null) {
            try {
                imageView.setImageURI(Uri.parse(avatarUriStr));
            } catch (Exception e) {
                imageView.setImageResource(avatarRes);
            }
        } else {
            imageView.setImageResource(avatarRes);
        }
    }

    private void showPhotoOptionDialog(ImageView ivProfile) {
        String[] options = {
                "🖼️ ជ្រើសរើសពី Gallery & បង្ហោះទៅប្រព័ន្ធ",
                "👤 ជ្រើសរើសរូបតំណាង (Choose Avatar Icon)",
                "🔄 កំណត់រូបភាពដើម (Reset Photo)"
        };
        new AlertDialog.Builder(this)
                .setTitle("ប្តូររូបភាព Profile")
                .setItems(options, (dialog, which) -> {
                    if (which == 0) {
                        Intent intent = new Intent(Intent.ACTION_PICK, MediaStore.Images.Media.EXTERNAL_CONTENT_URI);
                        imagePickerLauncher.launch(intent);
                    } else if (which == 1) {
                        showAvatarSelectionDialog(ivProfile);
                    } else if (which == 2) {
                        getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE).edit()
                                .remove("userAvatarUri")
                                .remove("remoteAvatarUrl")
                                .putInt("userAvatar", android.R.drawable.ic_menu_camera)
                                .apply();
                        refreshWelcomeText();
                        if (ivProfile != null) ivProfile.setImageResource(android.R.drawable.ic_menu_camera);
                        Toast.makeText(this, "បានកំណត់រូបភាពដើមវិញ!", Toast.LENGTH_SHORT).show();
                    }
                })
                .show();
    }

    private void showAvatarSelectionDialog(ImageView ivProfile) {
        int[] sampleAvatars = {
                getResId("img_pork_rice"),
                getResId("img_iced_coffee"),
                getResId("img_green_tea"),
                getResId("img_kuy_teav"),
                android.R.drawable.ic_menu_camera,
                android.R.drawable.star_big_on
        };
        String[] avatarNames = {"បាយសាច់ជ្រូក 🍛", "កាហ្វេ ☕", "តែបៃតង 🍵", "គុយទាវ 🍜", "រូបថត 📷", "ផ្កាយ ⭐"};

        new AlertDialog.Builder(this)
                .setTitle("ជ្រើសរើសរូបតំណាង")
                .setItems(avatarNames, (dialog, which) -> {
                    int resId = sampleAvatars[which];
                    getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE).edit()
                            .remove("userAvatarUri")
                            .remove("remoteAvatarUrl")
                            .putInt("userAvatar", resId)
                            .apply();
                    refreshWelcomeText();
                    if (ivProfile != null) ivProfile.setImageResource(resId);
                    Toast.makeText(this, "បានប្តូររូបតំណាង!", Toast.LENGTH_SHORT).show();
                })
                .show();
    }

    private void loadStaffDashboard() {
        lastLoadedLayoutId = LAYOUT_STAFF;
        toggleMainHeader(false);
        toggleStickySearch(false, null, false);
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_staff_dashboard, contentFrame, false);
        contentFrame.addView(v);

        v.findViewById(R.id.btnBackFromStaff).setOnClickListener(view -> {
            loadProfileContent();
            updateNavUI(navProfile);
        });

        renderStaffDashboard(v);

        ApiClient.get(this, "/staff/orders", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                try {
                    JSONObject obj = new JSONObject(rawBody);
                    JSONArray arr = obj.optJSONArray("orders");
                    staffOrders.clear();
                    if (arr != null) {
                        for (int i = 0; i < arr.length(); i++) {
                            staffOrders.add(parseOrderModel(arr.getJSONObject(i)));
                        }
                    }
                    JSONObject stats = obj.optJSONObject("stats");
                    if (stats != null) {
                        staffCompletedPaidCount = stats.optInt("completed_paid_count", 0);
                        staffTotalRevenueKhr = stats.optInt("total_revenue_khr", 0);
                        staffFormattedRevenueUsd = stats.optString("formatted_revenue", "$0.00");
                    }
                    if (lastLoadedLayoutId == LAYOUT_STAFF) {
                        renderStaffDashboard(v);
                    }
                } catch (Exception ignored) {}
            }

            @Override
            public void onError(String message, int statusCode) {
                Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
            }
        });
    }

    private void renderStaffDashboard(View v) {
        LinearLayout ordersContainer = v.findViewById(R.id.staffOrdersContainer);
        LinearLayout popularContainer = v.findViewById(R.id.staffPopularContainer);
        TextView tvRevenue = v.findViewById(R.id.tvStaffTotalRevenue);
        if (ordersContainer == null || popularContainer == null || tvRevenue == null) return;

        ordersContainer.removeAllViews();
        popularContainer.removeAllViews();

        tvRevenue.setText(ApiClient.formatKhr(staffTotalRevenueKhr) + " (" + staffFormattedRevenueUsd + " • " + staffCompletedPaidCount + " orders)");

        if (staffOrders.isEmpty()) {
            TextView empty = new TextView(this);
            empty.setText("មិនទាន់មានការបញ្ជាទិញនៅក្នុងផ្ទះបាយទេ។");
            empty.setGravity(Gravity.CENTER);
            empty.setPadding(0, 100, 0, 100);
            ordersContainer.addView(empty);
        } else {
            for (OrderModel o : staffOrders) {
                View item = inflater.inflate(R.layout.item_staff_order, ordersContainer, false);
                ((TextView) item.findViewById(R.id.tvStaffOrderId)).setText(
                        "#" + o.id + " (" + o.pickupCode + ") • " + o.customerName + " • ⏰ " + o.pickupTime
                );
                ((TextView) item.findViewById(R.id.tvStaffOrderTotal)).setText(
                        "សរុប៖ " + ApiClient.formatPriceDisplay(o.total, o.totalUsd)
                );

                TextView badgeFood = item.findViewById(R.id.tvStaffOrderBadge);
                if ("Pending".equals(o.status)) {
                    badgeFood.setText("កំពុងរង់ចាំ ⏳");
                    badgeFood.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#FFF3E0")));
                    badgeFood.setTextColor(Color.parseColor("#F37A20"));
                } else if ("Preparing".equals(o.status)) {
                    badgeFood.setText("កំពុងចម្អិន 👨‍🍳");
                    badgeFood.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#E3F2FD")));
                    badgeFood.setTextColor(Color.parseColor("#1976D2"));
                } else if ("Ready".equals(o.status)) {
                    badgeFood.setText("រួចរាល់ 🍽️");
                    badgeFood.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#E8F5E9")));
                    badgeFood.setTextColor(Color.parseColor("#2E7D32"));
                } else if ("Completed".equals(o.status)) {
                    badgeFood.setText("បានទទួល 🏠");
                    badgeFood.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#ECEFF1")));
                    badgeFood.setTextColor(Color.parseColor("#455A64"));
                } else {
                    badgeFood.setText(o.status);
                }

                TextView badgePay = item.findViewById(R.id.tvStaffPaymentBadge);
                if (o.isPaid) {
                    badgePay.setText("💳 បានបង់ប្រាក់ (" + o.paymentMethod + ")");
                    badgePay.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#E8F5E9")));
                    badgePay.setTextColor(Color.parseColor("#2E7D32"));
                } else {
                    badgePay.setText("💵 មិនទាន់បង់ (" + o.paymentMethod + ")");
                    badgePay.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#FFEBEE")));
                    badgePay.setTextColor(Color.parseColor("#C62828"));
                }

                LinearLayout itemsContainer = item.findViewById(R.id.llStaffItemsContainer);
                if (o.items != null) {
                    for (CartItem ci : o.items) {
                        View row = inflater.inflate(R.layout.item_staff_food_row, itemsContainer, false);
                        ((TextView) row.findViewById(R.id.tvStaffFoodName)).setText(ci.name);
                        ((TextView) row.findViewById(R.id.tvStaffFoodQty)).setText(ci.quantity + "x");
                        bindCartItemImage(ci, row.findViewById(R.id.ivStaffFoodImg));
                        itemsContainer.addView(row);
                    }
                }

                View btnStart = item.findViewById(R.id.btnStaffStart);
                View btnReady = item.findViewById(R.id.btnStaffReady);
                View btnComplete = item.findViewById(R.id.btnStaffComplete);
                View btnPay = item.findViewById(R.id.btnStaffRecordPayment);

                btnStart.setVisibility("Pending".equals(o.status) ? View.VISIBLE : View.GONE);
                btnReady.setVisibility("Preparing".equals(o.status) ? View.VISIBLE : View.GONE);
                btnComplete.setVisibility("Ready".equals(o.status) ? View.VISIBLE : View.GONE);
                btnPay.setVisibility((o.isCashDue && !o.isPaid) ? View.VISIBLE : View.GONE);

                btnStart.setOnClickListener(view -> updateStaffOrderStatus(o, "preparing"));
                btnReady.setOnClickListener(view -> updateStaffOrderStatus(o, "ready"));
                btnComplete.setOnClickListener(view -> updateStaffOrderStatus(o, "completed"));
                btnPay.setOnClickListener(view -> confirmStaffCashPayment(o));

                ordersContainer.addView(item);
            }
        }

        for (FoodItem f : allFood) {
            if (f.rating >= 4.4f) {
                View card = inflater.inflate(R.layout.item_popular_card, popularContainer, false);
                LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(
                        (int) (140 * getResources().getDisplayMetrics().density),
                        LinearLayout.LayoutParams.WRAP_CONTENT
                );
                lp.setMargins(0, 0, (int) (12 * getResources().getDisplayMetrics().density), 0);
                card.setLayoutParams(lp);
                ((TextView) card.findViewById(R.id.tvPopularNameKh)).setText(f.nameKh);
                ((TextView) card.findViewById(R.id.tvPopularPrice)).setText(
                        ApiClient.formatKhr(f.price) + (f.isAvailable ? "" : " (អស់)")
                );
                ImageLoader.load(card.findViewById(R.id.ivPopularImg), f.imageUrl, f.imageResId);
                card.findViewById(R.id.btnPopularAdd).setVisibility(View.GONE);
                card.findViewById(R.id.btnFavPopular).setVisibility(View.GONE);
                popularContainer.addView(card);
            }
        }
    }

    private void updateStaffOrderStatus(OrderModel order, String targetStatus) {
        try {
            JSONObject body = new JSONObject();
            body.put("status", targetStatus);
            ApiClient.post(this, "/staff/orders/" + order.serverId + "/status", body, new ApiClient.ApiCallback() {
                @Override
                public void onSuccess(String rawBody, int statusCode) {
                    Toast.makeText(HomeActivity.this, "បានប្តូរស្ថានភាពកម្ម៉ង់ #" + order.id + " ✅", Toast.LENGTH_SHORT).show();
                    loadStaffDashboard();
                    fetchOrdersFromServer(false);
                }

                @Override
                public void onError(String message, int statusCode) {
                    Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                }
            });
        } catch (Exception ignored) {}
    }

    private void confirmStaffCashPayment(OrderModel order) {
        ApiClient.post(this, "/staff/orders/" + order.serverId + "/confirm-cash", new JSONObject(), new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                Toast.makeText(HomeActivity.this, "បានបញ្ជាក់ការទទួលប្រាក់សុទ្ធសម្រាប់ #" + order.id + " 💳", Toast.LENGTH_SHORT).show();
                loadStaffDashboard();
                fetchOrdersFromServer(false);
            }

            @Override
            public void onError(String message, int statusCode) {
                Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
            }
        });
    }

    private void loadManageMenuDashboard() {
        lastLoadedLayoutId = LAYOUT_MANAGE_MENU;
        toggleMainHeader(false);
        toggleStickySearch(false, null, false);
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_manage_menu, contentFrame, false);
        contentFrame.addView(v);

        renderManageMenuList(v);

        ApiClient.get(this, "/staff/menu", new ApiClient.ApiCallback() {
            @Override
            public void onSuccess(String rawBody, int statusCode) {
                try {
                    JSONArray arr = new JSONArray(rawBody);
                    allFood.clear();
                    for (int i = 0; i < arr.length(); i++) {
                        allFood.add(parseFoodItem(arr.getJSONObject(i)));
                    }
                    if (lastLoadedLayoutId == LAYOUT_MANAGE_MENU) {
                        renderManageMenuList(v);
                    }
                } catch (Exception ignored) {}
            }

            @Override
            public void onError(String message, int statusCode) {
                Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
            }
        });

        v.findViewById(R.id.btnAddFoodItem).setOnClickListener(view -> showAddFoodDialog());
        v.findViewById(R.id.btnBackFromManage).setOnClickListener(view -> {
            fetchMenuFromServer(false);
            loadProfileContent();
            updateNavUI(navProfile);
        });
    }

    private void renderManageMenuList(View v) {
        LinearLayout menuContainer = v.findViewById(R.id.manageMenuContainer);
        if (menuContainer == null) return;
        menuContainer.removeAllViews();

        for (FoodItem f : allFood) {
            View item = inflater.inflate(R.layout.item_manage_food, menuContainer, false);
            ((TextView) item.findViewById(R.id.tvManageFoodName)).setText(f.nameKh + " (" + f.counterName + ")");
            ((TextView) item.findViewById(R.id.tvManageFoodPrice)).setText(ApiClient.formatPriceDisplay(f.price, f.priceUsd));
            ImageLoader.load(item.findViewById(R.id.ivManageFoodImg), f.imageUrl, f.imageResId);

            TextView tvStock = item.findViewById(R.id.tvManageFoodStock);
            if (tvStock != null) {
                if (f.isAvailable) {
                    tvStock.setText("ស្ថានភាព៖ មានលក់ (Available on Website & App)");
                    tvStock.setTextColor(Color.parseColor("#4CAF50"));
                } else {
                    tvStock.setText("ស្ថានភាព៖ អស់ពីស្តុក (Sold Out)");
                    tvStock.setTextColor(Color.parseColor("#D32F2F"));
                }
            }

            View btnToggle = item.findViewById(R.id.btnToggleStock);
            if (btnToggle != null) {
                btnToggle.setOnClickListener(view -> showStockEditDialog(f));
            }

            item.findViewById(R.id.btnDeleteFood).setOnClickListener(view -> {
                new AlertDialog.Builder(this)
                        .setTitle("លុបមុខម្ហូប")
                        .setMessage("តើអ្នកពិតជាចង់លុប «" + f.nameKh + "» ចេញពីប្រព័ន្ធមែនទេ?")
                        .setPositiveButton("លុប", (d, w) -> {
                            ApiClient.delete(this, "/staff/menu/" + f.serverId, new ApiClient.ApiCallback() {
                                @Override
                                public void onSuccess(String rawBody, int statusCode) {
                                    allFood.remove(f);
                                    loadManageMenuDashboard();
                                    Toast.makeText(HomeActivity.this, "បានលុបមុខម្ហូបចេញពីប្រព័ន្ធ!", Toast.LENGTH_SHORT).show();
                                }

                                @Override
                                public void onError(String message, int statusCode) {
                                    Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                                }
                            });
                        })
                        .setNegativeButton("បោះបង់", null)
                        .show();
            });
            menuContainer.addView(item);
        }
    }

    private void showStockEditDialog(FoodItem f) {
        new AlertDialog.Builder(this)
                .setTitle("កែប្រែស្ថានភាព៖ " + f.nameKh)
                .setMessage("បច្ចុប្បន្ន៖ " + (f.isAvailable ? "មានលក់ (Available)" : "អស់ពីស្តុក (Sold Out)"))
                .setPositiveButton(f.isAvailable ? "កំណត់ថា «អស់ពីស្តុក»" : "កំណត់ថា «មានលក់វិញ»", (dialog, which) -> {
                    try {
                        JSONObject body = new JSONObject();
                        body.put("is_available", !f.isAvailable);
                        ApiClient.post(this, "/staff/menu/" + f.serverId, body, new ApiClient.ApiCallback() {
                            @Override
                            public void onSuccess(String rawBody, int statusCode) {
                                f.isAvailable = !f.isAvailable;
                                f.stock = f.isAvailable ? 50 : 0;
                                loadManageMenuDashboard();
                                Toast.makeText(HomeActivity.this, "បានធ្វើបច្ចុប្បន្នភាពលើ Website & App ✅", Toast.LENGTH_SHORT).show();
                            }

                            @Override
                            public void onError(String message, int statusCode) {
                                Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                            }
                        });
                    } catch (Exception ignored) {}
                })
                .setNegativeButton("បោះបង់", null)
                .show();
    }

    private void showAddFoodDialog() {
        AlertDialog.Builder builder = new AlertDialog.Builder(this);
        builder.setTitle("បន្ថែមមុខម្ហូបថ្មីទៅប្រព័ន្ធ (Add Menu Item)");
        View dv = inflater.inflate(R.layout.layout_add_food_dialog, null);
        builder.setView(dv);

        AlertDialog dialog = builder.create();

        dv.findViewById(R.id.btnDialogAdd).setOnClickListener(v -> {
            String nameKh = ((EditText) dv.findViewById(R.id.etAddNameKh)).getText().toString().trim();
            String nameEn = ((EditText) dv.findViewById(R.id.etAddNameEn)).getText().toString().trim();
            String priceStr = ((EditText) dv.findViewById(R.id.etAddPrice)).getText().toString().trim();
            String stockStr = ((EditText) dv.findViewById(R.id.etAddStock)).getText().toString().trim();

            if (nameKh.isEmpty() || priceStr.isEmpty()) {
                Toast.makeText(this, "សូមបញ្ចូលឈ្មោះម្ហូប និងតម្លៃ (៛)!", Toast.LENGTH_SHORT).show();
                return;
            }

            try {
                int priceKhr = Integer.parseInt(priceStr);
                boolean available = stockStr.isEmpty() || Integer.parseInt(stockStr) > 0;

                JSONObject body = new JSONObject();
                body.put("name", !nameEn.isEmpty() && !nameEn.equals(nameKh) ? (nameKh + " (" + nameEn + ")") : nameKh);
                body.put("description", !nameEn.isEmpty() ? nameEn : nameKh);
                body.put("price_khr", priceKhr);
                body.put("is_available", available);

                ApiClient.post(this, "/staff/menu", body, new ApiClient.ApiCallback() {
                    @Override
                    public void onSuccess(String rawBody, int statusCode) {
                        dialog.dismiss();
                        loadManageMenuDashboard();
                        Toast.makeText(HomeActivity.this, "បន្ថែមមុខម្ហូបទៅក្នុងប្រព័ន្ធជោគជ័យ! ✅", Toast.LENGTH_SHORT).show();
                    }

                    @Override
                    public void onError(String message, int statusCode) {
                        Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                    }
                });
            } catch (Exception e) {
                Toast.makeText(this, "តម្លៃមិនត្រឹមត្រូវ!", Toast.LENGTH_SHORT).show();
            }
        });

        dialog.show();
    }

    private void refreshWelcomeText() {
        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        boolean isGuest = pref.getBoolean("isGuest", false);
        String userName = pref.getString("userName", isGuest ? "ភ្ញៀវកិត្តិយស" : "និស្សិត");

        if (cvProfileHeader != null && cvProfileHeader.getVisibility() == View.VISIBLE) {
            tvWelcome.setText("សួស្តី " + userName + "!");
        }
        if (tvWelcomeSubtitle != null && !isGuest && pref.getBoolean("isLoggedIn", false)) {
            String walletUsd = pref.getString("formattedWalletBalance", "$0.00");
            int pts = pref.getInt("bitePoints", 0);
            tvWelcomeSubtitle.setText("💳 Wallet: " + walletUsd + " • ⭐ " + pts + " Bite Points");
        }

        ImageView imgP = findViewById(R.id.imgProfile);
        loadProfileImageInto(imgP, pref);
    }

    private void showEditNameDialog(TextView tvNameDisplay) {
        AlertDialog.Builder builder = new AlertDialog.Builder(this);
        builder.setTitle("កែប្រែឈ្មោះគណនី (Update Profile Name)");
        final EditText input = new EditText(this);
        input.setPadding(40, 20, 40, 20);
        input.setText(tvNameDisplay.getText().toString());
        builder.setView(input);
        builder.setPositiveButton("រក្សាទុក", (dialog, which) -> {
            String newName = input.getText().toString().trim();
            if (!newName.isEmpty()) {
                try {
                    JSONObject body = new JSONObject();
                    body.put("name", newName);
                    ApiClient.post(this, "/me", body, new ApiClient.ApiCallback() {
                        @Override
                        public void onSuccess(String rawBody, int statusCode) {
                            try {
                                JSONObject resp = new JSONObject(rawBody);
                                JSONObject user = resp.optJSONObject("user");
                                if (user != null) {
                                    ApiClient.saveUserSession(HomeActivity.this, user, null, null);
                                }
                            } catch (Exception ignored) {}
                            tvNameDisplay.setText(newName);
                            refreshWelcomeText();
                            Toast.makeText(HomeActivity.this, "បានកែប្រែឈ្មោះលើប្រព័ន្ធជោគជ័យ! ✅", Toast.LENGTH_SHORT).show();
                        }

                        @Override
                        public void onError(String message, int statusCode) {
                            Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                        }
                    });
                } catch (Exception ignored) {}
            }
        });
        builder.setNegativeButton("បោះបង់", (dialog, which) -> dialog.cancel());
        builder.show();
    }

    private void calculateProfileStats(View v) {
        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        int totalOrders = !orderHistory.isEmpty() ? orderHistory.size() : pref.getInt("profileOrdersCount", 0);
        int totalSpent = 0;
        if (!orderHistory.isEmpty()) {
            for (OrderModel o : orderHistory) {
                if (!"Cancelled".equalsIgnoreCase(o.status)) totalSpent += o.total;
            }
        } else {
            totalSpent = pref.getInt("profileTotalSpentKhr", 0);
        }

        TextView tvOrders = v.findViewById(R.id.tvStatTotalOrders);
        TextView tvSpent = v.findViewById(R.id.tvStatTotalSpent);
        if (tvOrders != null) tvOrders.setText(String.valueOf(totalOrders));
        if (tvSpent != null) {
            if (totalSpent >= 1000) {
                tvSpent.setText((totalSpent / 1000) + "k៛");
            } else {
                tvSpent.setText(totalSpent + "៛");
            }
        }
    }

    private void highlightSortBar(View v, String mode) {
        TextView sp = v.findViewById(R.id.sortPriceSticky);
        TextView sr = v.findViewById(R.id.sortRatingSticky);
        if (sp == null || sr == null) return;

        int gray = Color.parseColor("#555555");
        sp.setSelected(false); sp.setTextColor(gray);
        sr.setSelected(false); sr.setTextColor(gray);
        if ("Price".equals(mode)) {
            sp.setSelected(true);
            sp.setTextColor(Color.WHITE);
        } else if ("Rating".equals(mode)) {
            sr.setSelected(true);
            sr.setTextColor(Color.WHITE);
        }
    }

    // ─── Notifications Inbox ──────────────────────────────────────────────────

    private void loadNotificationsContent() {
        toggleMainHeader(false);
        toggleStickySearch(false, null, false);
        isShowingNotifications = true;
        renderNotificationsView();
    }

    private void renderNotificationsView() {
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_notifications_content, contentFrame, false);
        contentFrame.addView(v);
        LinearLayout container = v.findViewById(R.id.notificationsContainer);
        View llEmpty = v.findViewById(R.id.llEmptyNotifications);

        if (notifications.isEmpty()) {
            llEmpty.setVisibility(View.VISIBLE);
        } else {
            llEmpty.setVisibility(View.GONE);
            for (NotificationItem n : notifications) {
                View item = inflater.inflate(R.layout.item_notification, container, false);
                ((TextView) item.findViewById(R.id.tvNotifTitle)).setText(n.title);
                ((TextView) item.findViewById(R.id.tvNotifMessage)).setText(n.message);
                ((TextView) item.findViewById(R.id.tvNotifTime)).setText(n.time);

                ImageView icon = item.findViewById(R.id.ivNotifIcon);
                View iconBg = item.findViewById(R.id.notifIconBg);

                if ("Promo".equals(n.type)) {
                    icon.setImageResource(android.R.drawable.ic_menu_send);
                    iconBg.setBackgroundColor(Color.parseColor("#FFE0B2"));
                } else if ("Order".equals(n.type)) {
                    icon.setImageResource(android.R.drawable.ic_menu_myplaces);
                    iconBg.setBackgroundColor(Color.parseColor("#C8E6C9"));
                } else {
                    icon.setImageResource(android.R.drawable.ic_dialog_info);
                    iconBg.setBackgroundColor(Color.parseColor("#BBDEFB"));
                }

                item.findViewById(R.id.unreadIndicator).setVisibility(n.isRead ? View.GONE : View.VISIBLE);
                item.setOnClickListener(view -> {
                    if (!n.isRead) {
                        n.isRead = true;
                        item.findViewById(R.id.unreadIndicator).setVisibility(View.GONE);
                        updateNotifBadge();
                        if (!n.isAnnouncement && ApiClient.hasToken(this)) {
                            ApiClient.post(this, "/notifications/" + n.id + "/read", new JSONObject(), null);
                        }
                    }
                });
                item.findViewById(R.id.btnDeleteNotif).setOnClickListener(view -> {
                    notifications.remove(n);
                    renderNotificationsView();
                    updateNotifBadge();
                    if (!n.isAnnouncement && ApiClient.hasToken(this)) {
                        ApiClient.delete(this, "/notifications/" + n.id, null);
                    }
                });
                container.addView(item);
            }
        }

        v.findViewById(R.id.btnMarkAllRead).setOnClickListener(view -> {
            for (NotificationItem n : notifications) n.isRead = true;
            renderNotificationsView();
            updateNotifBadge();
            if (ApiClient.hasToken(this)) {
                ApiClient.post(this, "/notifications/read-all", new JSONObject(), null);
            }
        });
        v.findViewById(R.id.btnBackFromNotif).setOnClickListener(view -> goBackToPrevious());
    }

    // ─── Order History & Live Real-Time Order Tracking ────────────────────────

    private void loadOrdersContent() {
        toggleMainHeader(true);
        updateHeaderConfig("ប្រវត្តិកម្ម៉ង់", false);
        toggleStickySearch(false, null, false);
        lastLoadedLayoutId = R.layout.layout_orders_content;
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_orders_content, contentFrame, false);
        contentFrame.addView(v);

        LinearLayout container = v.findViewById(R.id.ordersContainer);
        View llEmpty = v.findViewById(R.id.llEmptyOrders);

        if (orderHistory.isEmpty()) {
            llEmpty.setVisibility(View.VISIBLE);
        } else {
            llEmpty.setVisibility(View.GONE);
            for (OrderModel o : orderHistory) {
                View item = inflater.inflate(R.layout.item_order_history, container, false);
                ((TextView) item.findViewById(R.id.tvOrderId)).setText("#" + o.id + " (" + o.pickupCode + ")");
                ((TextView) item.findViewById(R.id.tvOrderDate)).setText(
                        o.counterName + " • " + o.date + " • ⏰ " + o.pickupTime
                );
                TextView tvStatus = item.findViewById(R.id.tvOrderStatus);
                tvStatus.setText(o.status + (o.isAwaitingPayment ? " (Pay KHQR)" : ""));
                ((TextView) item.findViewById(R.id.tvOrderItems)).setText(o.itemsSummary);
                ((TextView) item.findViewById(R.id.tvOrderTotal)).setText(
                        ApiClient.formatPriceDisplay(o.total, o.totalUsd)
                );

                if ("Pending".equals(o.status)) {
                    tvStatus.setTextColor(Color.parseColor("#F37A20"));
                } else if ("Preparing".equals(o.status)) {
                    tvStatus.setTextColor(Color.parseColor("#1976D2"));
                } else if ("Ready".equals(o.status)) {
                    tvStatus.setTextColor(Color.parseColor("#2E7D32"));
                    tvStatus.setText("Ready ✅");
                } else if ("Cancelled".equals(o.status)) {
                    tvStatus.setTextColor(Color.parseColor("#C62828"));
                } else {
                    tvStatus.setTextColor(Color.parseColor("#4CAF50"));
                }

                item.setOnClickListener(view -> {
                    if (o.isAwaitingPayment && o.paymentDetail != null) {
                        showKhqrPaymentDialog(o.paymentDetail, o);
                    } else {
                        loadOrderTracking(o);
                    }
                });
                container.addView(item);
            }
        }
    }

    private void loadOrderTracking(OrderModel o) {
        activeTrackedOrder = o;
        lastLoadedLayoutId = LAYOUT_TRACKING;
        toggleMainHeader(false);
        toggleStickySearch(false, null, false);
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_order_tracking, contentFrame, false);
        contentFrame.addView(v);

        renderOrderTrackingDetails(v, o);

        v.findViewById(R.id.btnBackFromTracking).setOnClickListener(view -> {
            stopTrackingPoll();
            loadOrdersContent();
            updateNavUI(navOrders);
        });

        v.findViewById(R.id.btnLiveChat).setOnClickListener(view -> {
            stopTrackingPoll();
            loadChatSupport();
        });

        if (o.serverId > 0 && ApiClient.hasToken(this)) {
            startTrackingPoll(o.serverId);
        }
    }

    private void renderOrderTrackingDetails(View v, OrderModel o) {
        ((TextView) v.findViewById(R.id.tvTrackingOrderId)).setText("#" + o.id);

        TextView counterBadge = v.findViewById(R.id.tvTrackingCounterBadge);
        if (counterBadge != null) {
            counterBadge.setText(o.counterName + " • Code: " + o.pickupCode);
        }
        TextView counterTitle = v.findViewById(R.id.tvTrackingCounterTitle);
        if (counterTitle != null) {
            if ("Pending".equals(o.status) || "Preparing".equals(o.status)) {
                counterTitle.setText("Queue: " + o.ordersAhead + " ahead • ~" + Math.max(2, o.estimatedWaitMins) + " mins • " + o.paymentStatus);
            } else {
                counterTitle.setText(o.paymentMethod + " • " + o.paymentStatus);
            }
        }

        LinearLayout itemsContainer = v.findViewById(R.id.llTrackItemsContainer);
        itemsContainer.removeAllViews();
        if (o.items != null) {
            for (CartItem ci : o.items) {
                View row = inflater.inflate(R.layout.item_tracking_food_row, itemsContainer, false);
                ((TextView) row.findViewById(R.id.tvTrackFoodName)).setText(ci.name);
                ((TextView) row.findViewById(R.id.tvTrackFoodQty)).setText(ci.quantity + "x");
                bindCartItemImage(ci, row.findViewById(R.id.ivTrackFoodImg));
                itemsContainer.addView(row);
            }
        }

        ((TextView) v.findViewById(R.id.tvTrackingTotal)).setText(ApiClient.formatPriceDisplay(o.total, o.totalUsd));
        ((TextView) v.findViewById(R.id.tvTrackingTime)).setText(
                "ស្តង់៖ " + o.counterName + " | ⏰ ម៉ោងទទួល៖ " + (o.pickupTime != null ? o.pickupTime : "ASAP")
        );

        TextView statusLabel = v.findViewById(R.id.tvLiveStatusLabel);
        View icon1 = v.findViewById(R.id.stepIcon1);
        View icon2 = v.findViewById(R.id.stepIcon2);
        View icon3 = v.findViewById(R.id.stepIcon3);
        View icon4 = v.findViewById(R.id.stepIcon4);
        View line1 = v.findViewById(R.id.line1);
        View line2 = v.findViewById(R.id.line2);
        View line3 = v.findViewById(R.id.line3);

        int activeColor = Color.parseColor("#F37A20");
        int successColor = Color.parseColor("#4CAF50");
        int inactiveColor = Color.parseColor("#EEEEEE");
        int dangerColor = Color.parseColor("#C62828");

        icon1.setBackgroundTintList(ColorStateList.valueOf(inactiveColor));
        icon2.setBackgroundTintList(ColorStateList.valueOf(inactiveColor));
        icon3.setBackgroundTintList(ColorStateList.valueOf(inactiveColor));
        icon4.setBackgroundTintList(ColorStateList.valueOf(inactiveColor));
        line1.setBackgroundColor(inactiveColor);
        line2.setBackgroundColor(inactiveColor);
        line3.setBackgroundColor(inactiveColor);

        if ("Cancelled".equals(o.status)) {
            statusLabel.setText("Cancelled ❌");
            statusLabel.setTextColor(dangerColor);
            icon1.setBackgroundTintList(ColorStateList.valueOf(dangerColor));
        } else if (o.isAwaitingPayment) {
            statusLabel.setText("Awaiting KHQR Payment 💳");
            statusLabel.setTextColor(activeColor);
            icon1.setBackgroundTintList(ColorStateList.valueOf(activeColor));
        } else if ("Accepted".equals(o.status) || "Pending".equals(o.status)) {
            statusLabel.setText("Order Sent to Kitchen ⏳");
            statusLabel.setTextColor(activeColor);
            icon1.setBackgroundTintList(ColorStateList.valueOf(activeColor));
        } else if ("Preparing".equals(o.status)) {
            statusLabel.setText("Chef is Cooking 👨‍🍳");
            statusLabel.setTextColor(activeColor);
            icon1.setBackgroundTintList(ColorStateList.valueOf(successColor));
            line1.setBackgroundColor(successColor);
            icon2.setBackgroundTintList(ColorStateList.valueOf(activeColor));
        } else if ("Ready".equals(o.status)) {
            statusLabel.setText("Ready for Pickup! ✅");
            statusLabel.setTextColor(successColor);
            icon1.setBackgroundTintList(ColorStateList.valueOf(successColor));
            line1.setBackgroundColor(successColor);
            icon2.setBackgroundTintList(ColorStateList.valueOf(successColor));
            line2.setBackgroundColor(successColor);
            icon3.setBackgroundTintList(ColorStateList.valueOf(activeColor));
        } else {
            statusLabel.setText("Order Completed 🏠");
            statusLabel.setTextColor(successColor);
            icon1.setBackgroundTintList(ColorStateList.valueOf(successColor));
            line1.setBackgroundColor(successColor);
            icon2.setBackgroundTintList(ColorStateList.valueOf(successColor));
            line2.setBackgroundColor(successColor);
            icon3.setBackgroundTintList(ColorStateList.valueOf(successColor));
            line3.setBackgroundColor(successColor);
            icon4.setBackgroundTintList(ColorStateList.valueOf(successColor));
        }

        Button btnCancel = v.findViewById(R.id.btnCancelOrder);
        if (btnCancel != null) {
            if (o.canCancel && o.serverId > 0) {
                btnCancel.setVisibility(View.VISIBLE);
                btnCancel.setOnClickListener(btn -> confirmCancelStudentOrder(o));
            } else {
                btnCancel.setVisibility(View.GONE);
            }
        }
    }

    private void confirmCancelStudentOrder(OrderModel o) {
        new AlertDialog.Builder(this)
                .setTitle("បោះបង់ការកម្ម៉ង់ #" + o.id)
                .setMessage("តើអ្នកពិតជាចង់បោះបង់ការកម្ម៉ង់នេះមែនទេ? (ប្រសិនបើបានបង់តាម Campus Wallet ប្រាក់នឹងបង្វិលចូលកាបូបវិញដោយស្វ័យប្រវត្តិ)")
                .setPositiveButton("បាទ/ចាស បោះបង់", (d, w) -> {
                    ApiClient.post(this, "/orders/" + o.serverId + "/cancel", new JSONObject(), new ApiClient.ApiCallback() {
                        @Override
                        public void onSuccess(String rawBody, int statusCode) {
                            try {
                                JSONObject resp = new JSONObject(rawBody);
                                Toast.makeText(HomeActivity.this, resp.optString("message", "បានបោះបង់ការកម្ម៉ង់!"), Toast.LENGTH_LONG).show();
                                JSONObject orderObj = resp.optJSONObject("order");
                                if (orderObj != null) {
                                    OrderModel updated = parseOrderModel(orderObj);
                                    activeTrackedOrder = updated;
                                    View current = contentFrame.getChildAt(0);
                                    if (current != null && lastLoadedLayoutId == LAYOUT_TRACKING) {
                                        renderOrderTrackingDetails(current, updated);
                                    }
                                }
                                stopTrackingPoll();
                                fetchOrdersFromServer(false);
                                fetchProfileFromServer();
                            } catch (Exception ignored) {}
                        }

                        @Override
                        public void onError(String message, int statusCode) {
                            Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                        }
                    });
                })
                .setNegativeButton("រក្សាទុក", null)
                .show();
    }

    private void startTrackingPoll(int serverOrderId) {
        stopTrackingPoll();
        trackingPollRunnable = new Runnable() {
            @Override
            public void run() {
                if (lastLoadedLayoutId != LAYOUT_TRACKING || serverOrderId <= 0) return;
                ApiClient.get(HomeActivity.this, "/orders/" + serverOrderId, new ApiClient.ApiCallback() {
                    @Override
                    public void onSuccess(String rawBody, int statusCode) {
                        if (lastLoadedLayoutId != LAYOUT_TRACKING) return;
                        try {
                            OrderModel refreshed = parseOrderModel(new JSONObject(rawBody));
                            activeTrackedOrder = refreshed;
                            View current = contentFrame.getChildAt(0);
                            if (current != null) {
                                renderOrderTrackingDetails(current, refreshed);
                            }
                            if ("Completed".equals(refreshed.status) || "Cancelled".equals(refreshed.status)) {
                                stopTrackingPoll();
                                fetchOrdersFromServer(false);
                                return;
                            }
                        } catch (Exception ignored) {}
                        trackingPollHandler.postDelayed(trackingPollRunnable, 5000);
                    }

                    @Override
                    public void onError(String message, int statusCode) {
                        trackingPollHandler.postDelayed(trackingPollRunnable, 8000);
                    }
                });
            }
        };
        trackingPollHandler.postDelayed(trackingPollRunnable, 5000);
    }

    private void stopTrackingPoll() {
        if (trackingPollRunnable != null) {
            trackingPollHandler.removeCallbacks(trackingPollRunnable);
        }
    }

    private void bindCartItemImage(CartItem ci, ImageView iv) {
        if (iv == null) return;
        int fallback = ImageLoader.resolveFallbackDrawable(this, ci.name, "Main");
        String url = ci.imageUrl;
        for (FoodItem f : allFood) {
            if (f.id.equals(ci.id)) {
                fallback = f.imageResId;
                if (url == null || url.isEmpty()) url = f.imageUrl;
                break;
            }
        }
        ImageLoader.load(iv, url, fallback);
    }

    // ─── Support Chat ─────────────────────────────────────────────────────────

    private void loadChatSupport() {
        toggleMainHeader(false);
        toggleStickySearch(false, null, false);
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_chat_support, contentFrame, false);
        contentFrame.addView(v);

        LinearLayout chatContainer = v.findViewById(R.id.chatMessagesContainer);
        EditText etMessage = v.findViewById(R.id.etChatMessage);
        ImageView btnSend = v.findViewById(R.id.btnSendMessage);
        final ScrollView scrollView = v.findViewById(R.id.chatScrollView);

        addChatBubble(chatContainer, "សួស្តី! តើមានអ្វីឱ្យខ្ញុំជួយបានទេទាក់ទងនឹងការកម្ម៉ង់របស់អ្នកនៅ CampusBite?", false);

        btnSend.setOnClickListener(view -> {
            String msg = etMessage.getText().toString().trim();
            if (!msg.isEmpty()) {
                addChatBubble(chatContainer, msg, true);
                etMessage.setText("");
                scrollView.post(() -> scrollView.fullScroll(View.FOCUS_DOWN));

                new Handler(Looper.getMainLooper()).postDelayed(() -> {
                    String reply = activeTrackedOrder != null
                            ? ("បាទ/ចាស! ការកម្ម៉ង់ #" + activeTrackedOrder.id + " នៅស្តង់ " + activeTrackedOrder.counterName + " មានស្ថានភាព៖ " + activeTrackedOrder.status + " (Code: " + activeTrackedOrder.pickupCode + ")។")
                            : "បាទ/ចាស! បុគ្គលិកស្តង់អាហារដ្ឋានកំពុងពិនិត្យមើលកម្ម៉ង់របស់អ្នក សូមរង់ចាំបន្តិច។";
                    addChatBubble(chatContainer, reply, false);
                    scrollView.post(() -> scrollView.fullScroll(View.FOCUS_DOWN));
                }, 1000);
            }
        });

        v.findViewById(R.id.btnBackFromChat).setOnClickListener(view -> {
            if (activeTrackedOrder != null) {
                loadOrderTracking(activeTrackedOrder);
            } else {
                goBackToPrevious();
            }
        });
    }

    private void addChatBubble(LinearLayout container, String message, boolean isSent) {
        View bubble = inflater.inflate(R.layout.item_chat_bubble, container, false);
        LinearLayout root = bubble.findViewById(R.id.llChatBubbleRoot);
        LinearLayout box = bubble.findViewById(R.id.llChatBubble);
        TextView tvMsg = bubble.findViewById(R.id.tvChatMessage);
        TextView tvTime = bubble.findViewById(R.id.tvChatTime);

        tvMsg.setText(message);
        tvTime.setText(new SimpleDateFormat("hh:mm a", Locale.ENGLISH).format(new Date()));

        if (isSent) {
            root.setGravity(Gravity.END);
            box.setBackgroundResource(R.drawable.bg_btn_login);
            tvMsg.setTextColor(Color.WHITE);
            tvTime.setTextColor(Color.parseColor("#EEEEEE"));
        } else {
            root.setGravity(Gravity.START);
            box.setBackgroundResource(R.drawable.bg_glass_card);
            box.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#E0E0E0")));
            tvMsg.setTextColor(Color.BLACK);
            tvTime.setTextColor(Color.GRAY);
        }
        container.addView(bubble);
    }

    private void goBackToPrevious() {
        isShowingNotifications = false;
        if (lastLoadedLayoutId == R.layout.layout_menu_content) {
            loadExploreMenuContent(); updateNavUI(navMenu);
        } else if (lastLoadedLayoutId == R.layout.layout_orders_content) {
            loadOrdersContent(); updateNavUI(navOrders);
        } else if (lastLoadedLayoutId == R.layout.layout_profile_content) {
            loadProfileContent(); updateNavUI(navProfile);
        } else if (lastLoadedLayoutId == R.layout.layout_cart_content) {
            loadCartContent(); updateNavUI(navCart);
        } else {
            loadHomeContent(); updateNavUI(navHome);
        }
    }

    private void updateNotifBadge() {
        int unreadCount = 0;
        for (NotificationItem n : notifications) if (!n.isRead) unreadCount++;

        View badge = findViewById(R.id.notifBadgeText);
        if (badge instanceof TextView) {
            if (unreadCount > 0) {
                badge.setVisibility(View.VISIBLE);
                ((TextView) badge).setText(String.valueOf(unreadCount));
            } else {
                badge.setVisibility(View.GONE);
            }
        }
        if (notifBadge != null) notifBadge.setVisibility(unreadCount > 0 ? View.VISIBLE : View.GONE);
    }

    // ─── Catalog Display & Favorites Sync ─────────────────────────────────────

    private boolean foodMatchesQuery(FoodItem f, String q) {
        if (q.isEmpty()) return true;
        return f.nameKh.toLowerCase(Locale.US).contains(q)
                || f.nameEn.toLowerCase(Locale.US).contains(q)
                || (f.counterName != null && f.counterName.toLowerCase(Locale.US).contains(q))
                || (f.rawCategoryName != null && f.rawCategoryName.toLowerCase(Locale.US).contains(q));
    }

    private void toggleFoodFavorite(FoodItem f, ImageView iconView, Runnable afterToggleUI) {
        if (!checkUserLoggedIn()) return;
        f.isFavorite = !f.isFavorite;
        animateFavorite(iconView, f.isFavorite);
        if (afterToggleUI != null) afterToggleUI.run();

        if (f.serverId > 0) {
            ApiClient.post(this, "/menu/" + f.serverId + "/favorite", new JSONObject(), new ApiClient.ApiCallback() {
                @Override
                public void onSuccess(String rawBody, int statusCode) {
                    try {
                        JSONObject resp = new JSONObject(rawBody);
                        f.isFavorite = resp.optBoolean("favorited", f.isFavorite);
                        updateFavoriteUI(iconView, f.isFavorite);
                    } catch (Exception ignored) {}
                }

                @Override
                public void onError(String message, int statusCode) {}
            });
        }
    }

    private void displayFilteredFood(View v) {
        LinearLayout c = v.findViewById(R.id.recommendedGridContainer);
        if (c == null) return;
        c.removeAllViews();
        String q = currentSearchQuery.toLowerCase(Locale.US).trim();
        int count = 0;

        for (FoodItem f : allFood) {
            boolean matchesCat = "All".equals(currentCategory)
                    || f.category.equals(currentCategory)
                    || ("Fav".equals(currentCategory) && f.isFavorite);
            if (matchesCat && foodMatchesQuery(f, q)) {
                count++;
                View card = inflater.inflate(R.layout.item_food_card, c, false);
                ((TextView) card.findViewById(R.id.tvFoodNameKh)).setText(f.nameKh);
                ((TextView) card.findViewById(R.id.tvFoodNameEn)).setText(f.nameEn);
                ((TextView) card.findViewById(R.id.tvFoodPrice)).setText(ApiClient.formatKhr(f.price));
                ((TextView) card.findViewById(R.id.tvFoodRating)).setText("★ " + String.format(Locale.US, "%.1f", f.rating));

                ImageView ivImg = card.findViewById(R.id.ivFoodImg);
                ImageLoader.load(ivImg, f.imageUrl, f.imageResId);

                card.findViewById(R.id.btnAddFood).setOnClickListener(view -> addFoodToCart(f));

                ImageView ivFav = card.findViewById(R.id.ivFavFoodIcon);
                updateFavoriteUI(ivFav, f.isFavorite);
                card.findViewById(R.id.btnFavFood).setOnClickListener(view -> toggleFoodFavorite(f, ivFav, () -> {
                    if ("Fav".equals(currentCategory)) {
                        new Handler(Looper.getMainLooper()).postDelayed(() -> {
                            displayFilteredFood(v);
                            displayPopularFood(v);
                        }, 250);
                    }
                }));

                card.setOnClickListener(view -> loadFoodDetail(f));
                c.addView(card);
            }
        }

        v.findViewById(R.id.llHeaderRecommended).setVisibility(count > 0 ? View.VISIBLE : View.GONE);
        v.findViewById(R.id.scrollRecommended).setVisibility(count > 0 ? View.VISIBLE : View.GONE);
        checkHomeEmptyState(v);
    }

    private void checkHomeEmptyState(View v) {
        LinearLayout rec = v.findViewById(R.id.recommendedGridContainer);
        LinearLayout pop = v.findViewById(R.id.popularItemsContainer);
        View emptyState = v.findViewById(R.id.llEmptyStateHome);

        if (rec != null && pop != null && emptyState != null) {
            boolean isEmpty = (rec.getChildCount() == 0 && pop.getChildCount() == 0);
            emptyState.setVisibility(isEmpty ? View.VISIBLE : View.GONE);

            TextView tvTitle = v.findViewById(R.id.tvEmptyStateTitle);
            TextView tvDesc = v.findViewById(R.id.tvEmptyStateDesc);
            if ("Fav".equals(currentCategory)) {
                tvTitle.setText("មិនទាន់មានចំណូលចិត្តទេ");
                tvDesc.setText("សូមចុចផ្កាយលើម្ហូបដែលអ្នកចូលចិត្ត ដើម្បីរក្សាទុកក្នុងគណនីរបស់អ្នក!");
            } else if (!currentSearchQuery.isEmpty()) {
                tvTitle.setText("រកមិនឃើញម្ហូបនេះទេ");
                tvDesc.setText("សូមព្យាយាមស្វែងរកឈ្មោះម្ហូប ឬស្តង់ផ្សេងទៀត!");
            } else if (allFood.isEmpty()) {
                tvTitle.setText("កំពុងភ្ជាប់ទៅកាន់ប្រព័ន្ធ...");
                tvDesc.setText("សូមអូសចុះក្រោមដើម្បី Refresh ឬពិនិត្យ ⚙️ Server API ក្នុង Profile។");
            }
        }
    }

    private void updateFavoriteUI(ImageView view, boolean isFav) {
        if (view == null) return;
        view.setImageResource(isFav ? android.R.drawable.btn_star_big_on : android.R.drawable.btn_star_big_off);
        view.setImageTintList(ColorStateList.valueOf(Color.parseColor(isFav ? "#FF5252" : "#BBBBBB")));
    }

    private void animateFavorite(ImageView view, boolean isFav) {
        updateFavoriteUI(view, isFav);
        view.setScaleX(0.7f);
        view.setScaleY(0.7f);
        view.animate().scaleX(1.2f).scaleY(1.2f).setDuration(150).withEndAction(() ->
                view.animate().scaleX(1.0f).scaleY(1.0f).setDuration(100).start()
        ).start();
    }

    private void displayFullMenuList(View v) {
        LinearLayout c = v.findViewById(R.id.fullMenuListContainer);
        if (c == null) return;
        c.removeAllViews();
        String q = currentSearchQuery.toLowerCase(Locale.US).trim();

        List<FoodItem> filtered = new ArrayList<>();
        for (FoodItem f : allFood) {
            boolean matchesPopular = !showOnlyPopular || f.rating >= 4.4f;
            boolean matchesCat = "All".equals(currentCategory)
                    || f.category.equals(currentCategory)
                    || ("Fav".equals(currentCategory) && f.isFavorite);
            if (matchesPopular && matchesCat && foodMatchesQuery(f, q)) {
                filtered.add(f);
            }
        }

        if ("Price".equals(currentSortMode)) {
            Collections.sort(filtered, (a, b) -> Integer.compare(a.priceCents, b.priceCents));
        } else if ("Rating".equals(currentSortMode)) {
            Collections.sort(filtered, (a, b) -> Float.compare(b.rating, a.rating));
        }

        for (FoodItem f : filtered) {
            View item = inflater.inflate(R.layout.item_menu_list, c, false);
            ((TextView) item.findViewById(R.id.tvMenuItemNameKh)).setText(f.nameKh);
            ((TextView) item.findViewById(R.id.tvMenuItemNameEn)).setText(f.nameEn);
            ((TextView) item.findViewById(R.id.tvMenuItemPrice)).setText(ApiClient.formatKhr(f.price));

            ImageView ivImg = item.findViewById(R.id.ivMenuItemImg);
            ImageLoader.load(ivImg, f.imageUrl, f.imageResId);

            item.findViewById(R.id.btnMenuListAdd).setOnClickListener(view -> addFoodToCart(f));

            ImageView btnFav = item.findViewById(R.id.btnMenuListFav);
            updateFavoriteUI(btnFav, f.isFavorite);
            btnFav.setOnClickListener(view -> toggleFoodFavorite(f, btnFav, () -> {
                if ("Fav".equals(currentCategory)) {
                    new Handler(Looper.getMainLooper()).postDelayed(() -> displayFullMenuList(v), 250);
                }
            }));

            item.setOnClickListener(view -> loadFoodDetail(f));
            c.addView(item);
        }
    }

    private void displayPopularFood(View v) {
        LinearLayout c = v.findViewById(R.id.popularItemsContainer);
        if (c == null) return;
        c.removeAllViews();
        List<FoodItem> popularList = new ArrayList<>(allFood);
        Collections.sort(popularList, (a, b) -> Float.compare(b.rating, a.rating));

        int count = 0;
        for (FoodItem f : popularList) {
            boolean matchesCat = "All".equals(currentCategory)
                    || f.category.equals(currentCategory)
                    || ("Fav".equals(currentCategory) && f.isFavorite);

            if (f.rating >= 4.4f && matchesCat) {
                count++;
                View card = inflater.inflate(R.layout.item_popular_card, c, false);
                ((TextView) card.findViewById(R.id.tvPopularNameKh)).setText(f.nameKh);
                ((TextView) card.findViewById(R.id.tvPopularPrice)).setText(ApiClient.formatKhr(f.price));

                ImageView ivImg = card.findViewById(R.id.ivPopularImg);
                ImageLoader.load(ivImg, f.imageUrl, f.imageResId);

                card.findViewById(R.id.btnPopularAdd).setOnClickListener(view -> addFoodToCart(f));

                ImageView btnFav = card.findViewById(R.id.btnFavPopular);
                updateFavoriteUI(btnFav, f.isFavorite);
                btnFav.setOnClickListener(view -> toggleFoodFavorite(f, btnFav, () -> {
                    if ("Fav".equals(currentCategory)) {
                        new Handler(Looper.getMainLooper()).postDelayed(() -> {
                            displayFilteredFood(v);
                            displayPopularFood(v);
                        }, 250);
                    }
                }));

                card.setOnClickListener(view -> loadFoodDetail(f));
                c.addView(card);
            }
        }

        v.findViewById(R.id.llHeaderPopular).setVisibility(count > 0 ? View.VISIBLE : View.GONE);
        v.findViewById(R.id.scrollPopular).setVisibility(count > 0 ? View.VISIBLE : View.GONE);
        checkHomeEmptyState(v);
    }

    // ─── Cart, Checkout & Real Multi-Method Payments ──────────────────────────

    private boolean checkUserLoggedIn() {
        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        boolean isLoggedIn = pref.getBoolean("isLoggedIn", false) && ApiClient.hasToken(this);
        if (!isLoggedIn) {
            new AlertDialog.Builder(this)
                    .setTitle("តម្រូវឱ្យចូលប្រើប្រាស់")
                    .setMessage("សម្រាប់ការកម្ម៉ង់អាហារ ចំណូលចិត្ត និងវាយតម្លៃ សូម Login ឬចុះឈ្មោះគណនីនិស្សិតជាមុនសិន!")
                    .setPositiveButton("Login / ចុះឈ្មោះ", (dialog, which) -> {
                        Intent intent = new Intent(HomeActivity.this, MainActivity.class);
                        intent.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
                        startActivity(intent);
                        finish();
                    })
                    .setNegativeButton("បោះបង់", (dialog, which) -> dialog.dismiss())
                    .show();
            return false;
        }
        return true;
    }

    private void addFoodToCart(FoodItem food) {
        if (!checkUserLoggedIn()) return;

        if (!food.isAvailable || food.stock <= 0) {
            Toast.makeText(this, "អាហារ «" + food.nameKh + "» អស់ពីស្តុកហើយ! (Sold Out)", Toast.LENGTH_SHORT).show();
            return;
        }

        CartItem existing = null;
        for (CartItem i : cartItems) {
            if (i.id.equals(food.id)) {
                existing = i;
                break;
            }
        }

        if (existing != null) {
            existing.quantity++;
        } else {
            CartItem ci = new CartItem(food.id, food.nameKh, food.price);
            ci.menuItemId = food.serverId;
            ci.priceCents = food.priceCents;
            ci.priceUsd = food.priceUsd;
            ci.imageUrl = food.imageUrl;
            cartItems.add(ci);
        }

        cartCount++;
        saveCartToPrefs();
        updateCartBadge();
        Toast.makeText(this, "បានបញ្ចូល «" + food.nameKh + "» ទៅក្នុងកន្ត្រក! 🛒", Toast.LENGTH_SHORT).show();
    }

    private void loadCartContent() {
        toggleMainHeader(true);
        updateHeaderConfig("កន្ត្រកទំនិញ", false);
        toggleStickySearch(false, null, false);
        lastLoadedLayoutId = R.layout.layout_cart_content;
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_cart_content, contentFrame, false);
        contentFrame.addView(v);
        LinearLayout c = v.findViewById(R.id.cartItemsContainer);

        if (cartItems.isEmpty()) {
            TextView t = new TextView(this);
            t.setText("កន្ត្រកទំនិញនៅទំនេរ...");
            t.setGravity(Gravity.CENTER);
            t.setPadding(0, 40, 0, 40);
            c.addView(t);
            v.findViewById(R.id.btnCheckout).setEnabled(false);
            v.findViewById(R.id.btnCheckout).setAlpha(0.5f);
        } else {
            for (CartItem i : cartItems) {
                View item = inflater.inflate(R.layout.item_cart_food, c, false);
                ((TextView) item.findViewById(R.id.tvCartItemName)).setText(i.name);
                ((TextView) item.findViewById(R.id.tvCartItemPrice)).setText(ApiClient.formatPriceDisplay(i.price, i.priceUsd));
                ((TextView) item.findViewById(R.id.tvQuantity)).setText(String.valueOf(i.quantity));

                bindCartItemImage(i, item.findViewById(R.id.ivCartItemImg));

                item.findViewById(R.id.btnPlus).setOnClickListener(view -> {
                    i.quantity++;
                    cartCount++;
                    saveCartToPrefs();
                    updateCartUI();
                });
                item.findViewById(R.id.btnMinus).setOnClickListener(view -> {
                    if (i.quantity > 1) {
                        i.quantity--;
                        cartCount--;
                        saveCartToPrefs();
                        updateCartUI();
                    } else {
                        showDeleteCartItemDialog(i);
                    }
                });
                View btnDelete = item.findViewById(R.id.btnDeleteCartItem);
                if (btnDelete != null) {
                    btnDelete.setOnClickListener(view -> showDeleteCartItemDialog(i));
                }
                c.addView(item);
            }
        }

        updateCartTotals(v.findViewById(R.id.tvSubtotal), v.findViewById(R.id.tvTotalAmount));

        v.findViewById(R.id.btnEatIn).setOnClickListener(view -> {
            selectedServiceMode = "dine_in";
            v.findViewById(R.id.btnEatIn).setSelected(true);
            v.findViewById(R.id.btnTakeaway).setSelected(false);
            ((TextView) v.findViewById(R.id.tvEatIn)).setTextColor(Color.WHITE);
            ((TextView) v.findViewById(R.id.tvTakeaway)).setTextColor(Color.parseColor("#555555"));
        });
        v.findViewById(R.id.btnTakeaway).setOnClickListener(view -> {
            selectedServiceMode = "take_away";
            v.findViewById(R.id.btnTakeaway).setSelected(true);
            v.findViewById(R.id.btnEatIn).setSelected(false);
            ((TextView) v.findViewById(R.id.tvTakeaway)).setTextColor(Color.WHITE);
            ((TextView) v.findViewById(R.id.tvEatIn)).setTextColor(Color.parseColor("#555555"));
        });

        if ("take_away".equals(selectedServiceMode)) {
            v.findViewById(R.id.btnTakeaway).performClick();
        } else {
            v.findViewById(R.id.btnEatIn).performClick();
        }

        v.findViewById(R.id.btnCheckout).setOnClickListener(view -> {
            if (!checkUserLoggedIn()) return;
            showChoosePaymentDialog();
        });
    }

    private void showChoosePaymentDialog() {
        int totalKhr = 0;
        int totalCents = 0;
        double totalUsd = 0;
        for (CartItem item : cartItems) {
            totalKhr += (item.price * item.quantity);
            totalCents += (item.priceCents * item.quantity);
            totalUsd += (item.priceUsd * item.quantity);
        }

        AlertDialog.Builder builder = new AlertDialog.Builder(this);
        View dv = inflater.inflate(R.layout.layout_choose_payment, null);
        builder.setView(dv);
        AlertDialog dialog = builder.create();
        if (dialog.getWindow() != null) dialog.getWindow().setBackgroundDrawableResource(android.R.color.transparent);

        LinearLayout summaryContainer = dv.findViewById(R.id.llOrderItemsSummary);
        if (summaryContainer != null) {
            summaryContainer.removeAllViews();
            for (CartItem item : cartItems) {
                RelativeLayout row = new RelativeLayout(this);
                row.setLayoutParams(new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT));
                row.setPadding(0, 4, 0, 4);

                TextView tvName = new TextView(this);
                tvName.setText(item.name + " x" + item.quantity);
                tvName.setTextColor(Color.parseColor("#444444"));
                tvName.setTypeface(null, Typeface.BOLD);

                TextView tvPrice = new TextView(this);
                tvPrice.setText(ApiClient.formatPriceDisplay(item.price * item.quantity, item.priceUsd * item.quantity));
                tvPrice.setTextColor(Color.parseColor("#111111"));
                tvPrice.setTypeface(null, Typeface.BOLD);

                RelativeLayout.LayoutParams lpPrice = new RelativeLayout.LayoutParams(RelativeLayout.LayoutParams.WRAP_CONTENT, RelativeLayout.LayoutParams.WRAP_CONTENT);
                lpPrice.addRule(RelativeLayout.ALIGN_PARENT_END);
                tvPrice.setLayoutParams(lpPrice);

                row.addView(tvName);
                row.addView(tvPrice);
                summaryContainer.addView(row);
            }
        }

        ((TextView) dv.findViewById(R.id.tvTotalPayment)).setText(ApiClient.formatPriceDisplay(totalKhr, totalUsd));

        SharedPreferences pref = getSharedPreferences(ApiClient.PREF_NAME, MODE_PRIVATE);
        int walletCents = pref.getInt("walletBalanceCents", 0);
        String walletUsdStr = pref.getString("formattedWalletBalance", "$0.00");
        RadioButton rbWallet = dv.findViewById(R.id.payWallet);
        RadioGroup rgMethods = dv.findViewById(R.id.rgPaymentMethods);
        if (rbWallet != null) {
            rbWallet.setText("💳 Campus Wallet (សមតុល្យ៖ " + walletUsdStr + ")");
            if (walletCents >= totalCents && totalCents > 0 && rgMethods != null) {
                rgMethods.check(R.id.payWallet);
            }
        }

        TextView tvSelectedPickupTime = dv.findViewById(R.id.tvSelectedPickupTime);
        View btnSelectPickupTime = dv.findViewById(R.id.btnSelectPickupTime);

        Calendar cal = Calendar.getInstance();
        cal.add(Calendar.MINUTE, 15);
        int initialHour = cal.get(Calendar.HOUR_OF_DAY);
        int initialMinute = cal.get(Calendar.MINUTE);

        int amPmHour = initialHour % 12;
        if (amPmHour == 0) amPmHour = 12;
        String amPmStr = initialHour >= 12 ? "PM" : "AM";
        final String[] selectedPickupTime = {String.format(Locale.ENGLISH, "%02d:%02d %s", amPmHour, initialMinute, amPmStr)};

        if (tvSelectedPickupTime != null) {
            tvSelectedPickupTime.setText(selectedPickupTime[0]);
        }

        if (btnSelectPickupTime != null) {
            btnSelectPickupTime.setOnClickListener(v -> {
                android.app.TimePickerDialog timePickerDialog = new android.app.TimePickerDialog(
                        HomeActivity.this,
                        (view, hourOfDay, minuteOfHour) -> {
                            int h = hourOfDay % 12;
                            if (h == 0) h = 12;
                            String period = hourOfDay >= 12 ? "PM" : "AM";
                            selectedPickupTime[0] = String.format(Locale.ENGLISH, "%02d:%02d %s", h, minuteOfHour, period);
                            if (tvSelectedPickupTime != null) {
                                tvSelectedPickupTime.setText(selectedPickupTime[0]);
                            }
                        },
                        initialHour, initialMinute, false
                );
                timePickerDialog.show();
            });
        }

        Button btnPayNow = dv.findViewById(R.id.btnPayNow);
        btnPayNow.setOnClickListener(v -> {
            String apiPaymentMethod = "counter_cash";
            String labelMethod = "Cash at Counter";

            if (rgMethods != null) {
                int checkedId = rgMethods.getCheckedRadioButtonId();
                if (checkedId == R.id.payWallet) {
                    apiPaymentMethod = "campus_wallet";
                    labelMethod = "Campus Wallet";
                } else if (checkedId == R.id.payKHQR) {
                    apiPaymentMethod = "khqr_demo";
                    labelMethod = "Bakong KHQR";
                } else if (checkedId == R.id.payABA) {
                    apiPaymentMethod = "khqr_demo";
                    labelMethod = "ABA KHQR";
                } else if (checkedId == R.id.payACLEDA) {
                    apiPaymentMethod = "khqr_demo";
                    labelMethod = "ACLEDA KHQR";
                } else if (checkedId == R.id.payWing) {
                    apiPaymentMethod = "khqr_demo";
                    labelMethod = "Wing KHQR";
                }
            }

            btnPayNow.setEnabled(false);
            btnPayNow.setText("កំពុងបញ្ជូនទៅផ្ទះបាយ...");
            submitOrderToServer(dialog, btnPayNow, apiPaymentMethod, labelMethod, selectedPickupTime[0]);
        });

        dialog.show();
    }

    private void submitOrderToServer(
            AlertDialog checkoutDialog,
            Button btnPayNow,
            String apiPaymentMethod,
            String labelMethod,
            String pickupTime
    ) {
        try {
            JSONArray itemsJson = new JSONArray();
            for (CartItem ci : cartItems) {
                if (ci.menuItemId <= 0) {
                    btnPayNow.setEnabled(true);
                    btnPayNow.setText("Confirm Order (បញ្ជាក់ការកម្ម៉ង់)");
                    Toast.makeText(this, "សូម Refresh បញ្ជីមុខម្ហូបពីប្រព័ន្ធជាមុនសិន!", Toast.LENGTH_LONG).show();
                    return;
                }
                JSONObject line = new JSONObject();
                line.put("menu_item_id", ci.menuItemId);
                line.put("quantity", ci.quantity);
                itemsJson.put(line);
            }

            JSONObject body = new JSONObject();
            body.put("items", itemsJson);
            body.put("payment_method", apiPaymentMethod);
            body.put("service_mode", selectedServiceMode);
            body.put("pickup_time", pickupTime);
            body.put("notes", "Mobile App (" + labelMethod + ")");

            ApiClient.post(this, "/orders", body, new ApiClient.ApiCallback() {
                @Override
                public void onSuccess(String rawBody, int statusCode) {
                    checkoutDialog.dismiss();
                    try {
                        JSONObject resp = new JSONObject(rawBody);
                        JSONArray createdArr = resp.optJSONArray("orders");
                        OrderModel primaryOrder = null;

                        if (createdArr != null && createdArr.length() > 0) {
                            for (int i = 0; i < createdArr.length(); i++) {
                                OrderModel om = parseOrderModel(createdArr.getJSONObject(i));
                                if (i == 0) primaryOrder = om;
                                orderHistory.add(0, om);
                                if (dbHelper != null) dbHelper.insertOrder(om);
                            }
                        } else if (resp.optJSONObject("order") != null) {
                            primaryOrder = parseOrderModel(resp.optJSONObject("order"));
                            orderHistory.add(0, primaryOrder);
                            if (dbHelper != null) dbHelper.insertOrder(primaryOrder);
                        }

                        cartItems.clear();
                        cartCount = 0;
                        saveCartToPrefs();
                        updateCartBadge();

                        fetchProfileFromServer();
                        fetchOrdersFromServer(false);
                        fetchNotificationsFromServer();

                        JSONObject paymentObj = resp.optJSONObject("payment");
                        if (paymentObj != null && "pending".equalsIgnoreCase(paymentObj.optString("status"))) {
                            loadOrdersContent();
                            updateNavUI(navOrders);
                            showKhqrPaymentDialog(paymentObj, primaryOrder);
                        } else {
                            Toast.makeText(
                                    HomeActivity.this,
                                    "បញ្ជាក់ការកម្ម៉ង់ជោគជ័យ! 🎉\nបានបញ្ជូនទៅផ្ទះបាយ (ម៉ោងទទួល៖ " + pickupTime + ")",
                                    Toast.LENGTH_LONG
                            ).show();
                            loadOrdersContent();
                            updateNavUI(navOrders);
                            if (primaryOrder != null) {
                                loadOrderTracking(primaryOrder);
                            }
                        }
                    } catch (Exception e) {
                        Toast.makeText(HomeActivity.this, e.getMessage(), Toast.LENGTH_LONG).show();
                    }
                }

                @Override
                public void onError(String message, int statusCode) {
                    btnPayNow.setEnabled(true);
                    btnPayNow.setText("Confirm Order (បញ្ជាក់ការកម្ម៉ង់)");
                    Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                }
            });
        } catch (Exception e) {
            btnPayNow.setEnabled(true);
            btnPayNow.setText("Confirm Order (បញ្ជាក់ការកម្ម៉ង់)");
            Toast.makeText(this, e.getMessage(), Toast.LENGTH_SHORT).show();
        }
    }

    /**
     * Bakong KHQR Settlement Dialog matching the Website's KHQR workflow (/payments/khqr/{payment}).
     */
    private void showKhqrPaymentDialog(JSONObject paymentJson, OrderModel linkedOrder) {
        int paymentId = paymentJson.optInt("id", 0);
        String reference = paymentJson.optString("reference", "PAY");
        String formattedUsd = paymentJson.optString("formatted_amount", "$0.00");
        String formattedKhr = paymentJson.optString("formatted_amount_khr", "0 ៛");
        String khqrPayload = paymentJson.optString("khqr_payload", "");
        boolean sandboxAvailable = paymentJson.optBoolean("is_sandbox_available", true);

        int pad = (int) (20 * getResources().getDisplayMetrics().density);
        LinearLayout box = new LinearLayout(this);
        box.setOrientation(LinearLayout.VERTICAL);
        box.setPadding(pad, pad / 2, pad, pad / 2);

        TextView tvInfo = new TextView(this);
        tvInfo.setText("វិក្កយបត្រ៖ " + reference + "\nចំនួនទឹកប្រាក់៖ " + formattedKhr + " (" + formattedUsd + ")\n\n"
                + "ការកម្ម៉ង់នឹងបញ្ជូនចូលផ្ទះបាយភ្លាមៗក្រោយពេលបញ្ជាក់ការទូទាត់ KHQR។");
        tvInfo.setTextColor(Color.parseColor("#222222"));
        tvInfo.setTextSize(14f);
        box.addView(tvInfo);

        if (!khqrPayload.isEmpty()) {
            TextView tvQr = new TextView(this);
            tvQr.setText("EMVCo KHQR Payload:\n" + (khqrPayload.length() > 96 ? khqrPayload.substring(0, 96) + "..." : khqrPayload));
            tvQr.setTextSize(11f);
            tvQr.setTextColor(Color.parseColor("#666666"));
            tvQr.setPadding(0, pad / 2, 0, pad / 2);
            box.addView(tvQr);
        }

        AlertDialog dialog = new AlertDialog.Builder(this)
                .setTitle("💳 Bakong KHQR Payment")
                .setView(box)
                .setCancelable(false)
                .create();

        if (sandboxAvailable && paymentId > 0) {
            Button btnSim = new Button(this);
            btnSim.setAllCaps(false);
            btnSim.setText("✅ បញ្ជាក់ការបង់ប្រាក់ KHQR (Confirm Sandbox Payment)");
            btnSim.setBackgroundResource(R.drawable.bg_btn_login);
            btnSim.setTextColor(Color.WHITE);
            btnSim.setOnClickListener(v -> {
                btnSim.setEnabled(false);
                btnSim.setText("កំពុងបញ្ជាក់ការទូទាត់...");
                ApiClient.post(this, "/payments/" + paymentId + "/simulate", new JSONObject(), new ApiClient.ApiCallback() {
                    @Override
                    public void onSuccess(String rawBody, int statusCode) {
                        dialog.dismiss();
                        Toast.makeText(HomeActivity.this, "បង់ប្រាក់ KHQR ជោគជ័យ! បញ្ជូនទៅផ្ទះបាយរួចរាល់ 🎉", Toast.LENGTH_LONG).show();
                        fetchOrdersFromServer(true);
                        fetchNotificationsFromServer();
                        try {
                            JSONObject resp = new JSONObject(rawBody);
                            JSONArray ordersArr = resp.optJSONArray("orders");
                            if (ordersArr != null && ordersArr.length() > 0) {
                                loadOrderTracking(parseOrderModel(ordersArr.getJSONObject(0)));
                            }
                        } catch (Exception ignored) {}
                    }

                    @Override
                    public void onError(String message, int statusCode) {
                        btnSim.setEnabled(true);
                        btnSim.setText("✅ បញ្ជាក់ការបង់ប្រាក់ KHQR (Confirm Sandbox Payment)");
                        Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                    }
                });
            });
            box.addView(btnSim);
        }

        Button btnCheck = new Button(this);
        btnCheck.setAllCaps(false);
        btnCheck.setText("🔄 ពិនិត្យស្ថានភាពធនាគារ (Check Payment Status)");
        btnCheck.setOnClickListener(v -> {
            ApiClient.get(this, "/payments/" + paymentId + "/status", new ApiClient.ApiCallback() {
                @Override
                public void onSuccess(String rawBody, int statusCode) {
                    try {
                        JSONObject resp = new JSONObject(rawBody);
                        if ("paid".equalsIgnoreCase(resp.optString("status"))) {
                            dialog.dismiss();
                            Toast.makeText(HomeActivity.this, "ការបង់ប្រាក់ KHQR ត្រូវបានបញ្ជាក់! ✅", Toast.LENGTH_LONG).show();
                            fetchOrdersFromServer(true);
                            JSONArray ordersArr = resp.optJSONArray("orders");
                            if (ordersArr != null && ordersArr.length() > 0) {
                                loadOrderTracking(parseOrderModel(ordersArr.getJSONObject(0)));
                            }
                        } else {
                            Toast.makeText(HomeActivity.this, "កំពុងរង់ចាំការផ្ទេរប្រាក់ (" + resp.optString("status") + ")...", Toast.LENGTH_SHORT).show();
                        }
                    } catch (Exception ignored) {}
                }

                @Override
                public void onError(String message, int statusCode) {
                    Toast.makeText(HomeActivity.this, message, Toast.LENGTH_SHORT).show();
                }
            });
        });
        box.addView(btnCheck);

        Button btnCancel = new Button(this);
        btnCancel.setAllCaps(false);
        btnCancel.setText("❌ បោះបង់វិក្កយបត្រ KHQR (Cancel)");
        btnCancel.setTextColor(Color.parseColor("#C62828"));
        btnCancel.setOnClickListener(v -> {
            ApiClient.post(this, "/payments/" + paymentId + "/cancel", new JSONObject(), new ApiClient.ApiCallback() {
                @Override
                public void onSuccess(String rawBody, int statusCode) {
                    dialog.dismiss();
                    Toast.makeText(HomeActivity.this, "បានបោះបង់ការបង់ប្រាក់ KHQR។", Toast.LENGTH_SHORT).show();
                    fetchOrdersFromServer(true);
                }

                @Override
                public void onError(String message, int statusCode) {
                    dialog.dismiss();
                }
            });
        });
        box.addView(btnCancel);

        dialog.show();
    }

    private void showDeleteCartItemDialog(CartItem item) {
        new AlertDialog.Builder(this)
                .setTitle("លុបមុខម្ហូប (Delete Item)")
                .setMessage("តើអ្នកពិតជាចង់លុបមុខម្ហូប «" + item.name + "» ចេញពីកន្ត្រកមែនទេ?")
                .setPositiveButton("បាទ/ចាស (Yes)", (dialog, which) -> {
                    cartCount -= item.quantity;
                    if (cartCount < 0) cartCount = 0;
                    cartItems.remove(item);
                    saveCartToPrefs();
                    updateCartUI();
                    Toast.makeText(this, "បានលុប «" + item.name + "» ចេញពីកន្ត្រក!", Toast.LENGTH_SHORT).show();
                })
                .setNegativeButton("បោះបង់ (Cancel)", (dialog, which) -> dialog.dismiss())
                .show();
    }

    private void updateCartUI() {
        loadCartContent();
        updateCartBadge();
    }

    private void updateCartBadge() {
        if (cartCount > 0) {
            tvNavCartBadge.setVisibility(View.VISIBLE);
            tvNavCartBadge.setText(String.valueOf(cartCount));
            tvNavCartBadge.setBackgroundResource(R.drawable.bg_btn_login);
            tvNavCartBadge.setBackgroundTintList(ColorStateList.valueOf(Color.RED));
        } else {
            tvNavCartBadge.setVisibility(View.GONE);
        }
    }

    private void updateCartTotals(TextView sub, TextView tot) {
        int khr = 0;
        double usd = 0;
        for (CartItem i : cartItems) {
            khr += (i.price * i.quantity);
            usd += (i.priceUsd * i.quantity);
        }
        String formatted = ApiClient.formatPriceDisplay(khr, usd);
        if (sub != null) sub.setText(formatted);
        if (tot != null) tot.setText(formatted);
    }

    // ─── Food Detail & Real Star Reviews ──────────────────────────────────────

    private void loadFoodDetail(FoodItem food) {
        activeDetailFood = food;
        lastLoadedLayoutId = LAYOUT_DETAIL;
        toggleMainHeader(false);
        toggleStickySearch(false, null, false);
        contentFrame.removeAllViews();
        View v = inflater.inflate(R.layout.layout_food_detail, contentFrame, false);
        contentFrame.addView(v);

        ((TextView) v.findViewById(R.id.tvDetailNameKh)).setText(food.nameKh);
        ((TextView) v.findViewById(R.id.tvDetailNameEn)).setText(
                food.counterName + " • " + food.rawCategoryName + " • ★ " + String.format(Locale.US, "%.1f", food.rating) + " (" + food.ratingCount + ")"
        );
        ((TextView) v.findViewById(R.id.tvDetailPrice)).setText(ApiClient.formatPriceDisplay(food.price, food.priceUsd));

        TextView tvDesc = v.findViewById(R.id.tvDetailDesc);
        if (tvDesc != null && food.description != null && !food.description.trim().isEmpty()) {
            tvDesc.setText(food.description);
        }

        ImageLoader.load(v.findViewById(R.id.ivDetailFoodImg), food.imageUrl, food.imageResId);

        selectedRating = 0;
        TextView[] stars = {
                v.findViewById(R.id.star1),
                v.findViewById(R.id.star2),
                v.findViewById(R.id.star3),
                v.findViewById(R.id.star4),
                v.findViewById(R.id.star5)
        };
        for (int i = 0; i < 5; i++) {
            final int index = i + 1;
            stars[i].setOnClickListener(view -> {
                selectedRating = index;
                for (int j = 0; j < 5; j++) stars[j].setText(j < index ? "★" : "☆");
            });
        }

        v.findViewById(R.id.btnSubmitRating).setOnClickListener(view -> {
            if (!checkUserLoggedIn()) return;
            if (selectedRating <= 0) {
                Toast.makeText(this, "សូមជ្រើសរើសផ្កាយពី 1 ដល់ 5!", Toast.LENGTH_SHORT).show();
                return;
            }
            try {
                JSONObject body = new JSONObject();
                body.put("rating", selectedRating);
                ApiClient.post(this, "/menu/" + food.serverId + "/reviews", body, new ApiClient.ApiCallback() {
                    @Override
                    public void onSuccess(String rawBody, int statusCode) {
                        try {
                            JSONObject resp = new JSONObject(rawBody);
                            food.rating = (float) resp.optDouble("rating_avg", food.rating);
                            food.ratingCount = resp.optInt("rating_count", food.ratingCount + 1);
                            if (lastLoadedLayoutId == LAYOUT_DETAIL && activeDetailFood == food) {
                                ((TextView) v.findViewById(R.id.tvDetailNameEn)).setText(
                                        food.counterName + " • " + food.rawCategoryName + " • ★ " + String.format(Locale.US, "%.1f", food.rating) + " (" + food.ratingCount + ")"
                                );
                            }
                        } catch (Exception ignored) {}
                        Toast.makeText(HomeActivity.this, "សូមអរគុណ! ការវាយតម្លៃត្រូវបានរក្សាទុកលើប្រព័ន្ធ ⭐", Toast.LENGTH_SHORT).show();
                    }

                    @Override
                    public void onError(String message, int statusCode) {
                        Toast.makeText(HomeActivity.this, message, Toast.LENGTH_LONG).show();
                    }
                });
            } catch (Exception ignored) {}
        });

        v.findViewById(R.id.btnBackFromDetail).setOnClickListener(view -> {
            loadHomeContent();
            updateNavUI(navHome);
        });
        v.findViewById(R.id.btnDetailAddToCart).setOnClickListener(view -> addFoodToCart(food));
    }

    // ─── Bottom Navigation & Header Helpers ───────────────────────────────────

    private void updateNavUI(View sel) {
        resetNavItems();
        if (sel != null) {
            sel.setSelected(true);
            int activeColor = Color.parseColor("#F37A20");
            sel.setBackgroundResource(R.drawable.bg_category_item);
            sel.setBackgroundTintList(ColorStateList.valueOf(Color.parseColor("#FFF3E0")));

            if (sel == navHome) { textHome.setTextColor(activeColor); textHome.setTypeface(null, Typeface.BOLD); iconHome.setAlpha(1.0f); }
            else if (sel == navMenu) { textMenu.setTextColor(activeColor); textMenu.setTypeface(null, Typeface.BOLD); iconMenu.setAlpha(1.0f); }
            else if (sel == navCart) { textCart.setTextColor(activeColor); textCart.setTypeface(null, Typeface.BOLD); iconCart.setAlpha(1.0f); }
            else if (sel == navOrders) { textOrders.setTextColor(activeColor); textOrders.setTypeface(null, Typeface.BOLD); iconOrders.setAlpha(1.0f); }
            else if (sel == navProfile) { textProfile.setTextColor(activeColor); textProfile.setTypeface(null, Typeface.BOLD); iconProfile.setAlpha(1.0f); }
        }
    }

    private void resetNavItems() {
        navHome.setSelected(false); navMenu.setSelected(false); navCart.setSelected(false); navOrders.setSelected(false); navProfile.setSelected(false);
        navHome.setBackground(null); navMenu.setBackground(null); navCart.setBackground(null); navOrders.setBackground(null); navProfile.setBackground(null);

        int gray = Color.parseColor("#888888");
        textHome.setTextColor(gray); textHome.setTypeface(null, Typeface.NORMAL);
        textMenu.setTextColor(gray); textMenu.setTypeface(null, Typeface.NORMAL);
        textCart.setTextColor(gray); textCart.setTypeface(null, Typeface.NORMAL);
        textOrders.setTextColor(gray); textOrders.setTypeface(null, Typeface.NORMAL);
        textProfile.setTextColor(gray); textProfile.setTypeface(null, Typeface.NORMAL);

        iconHome.setAlpha(0.5f); iconMenu.setAlpha(0.5f); iconCart.setAlpha(0.5f); iconOrders.setAlpha(0.5f); iconProfile.setAlpha(0.5f);
    }

    private int getResId(String resName) {
        int id = getResources().getIdentifier(resName, "drawable", getPackageName());
        return id != 0 ? id : android.R.drawable.ic_menu_gallery;
    }

    private void toggleMainHeader(boolean visible) {
        headerBar.setVisibility(visible ? View.VISIBLE : View.GONE);
        RelativeLayout.LayoutParams params = (RelativeLayout.LayoutParams) swipeRefresh.getLayoutParams();
        if (visible) {
            params.topMargin = (int) (-40 * getResources().getDisplayMetrics().density);
        } else {
            params.topMargin = 0;
        }
        swipeRefresh.setLayoutParams(params);
    }

    private void updateHeaderConfig(String title, boolean isHome) {
        if (cvProfileHeader == null || tvWelcome == null || tvHeaderTitleCenter == null) return;
        if (isHome) {
            cvProfileHeader.setVisibility(View.VISIBLE);
            tvWelcome.setVisibility(View.VISIBLE);
            if (tvWelcomeSubtitle != null) tvWelcomeSubtitle.setVisibility(View.VISIBLE);
            tvHeaderTitleCenter.setVisibility(View.GONE);
            refreshWelcomeText();
        } else {
            cvProfileHeader.setVisibility(View.GONE);
            tvWelcome.setVisibility(View.GONE);
            if (tvWelcomeSubtitle != null) tvWelcomeSubtitle.setVisibility(View.GONE);
            tvHeaderTitleCenter.setVisibility(View.VISIBLE);
            tvHeaderTitleCenter.setText(title);
        }
    }
}
