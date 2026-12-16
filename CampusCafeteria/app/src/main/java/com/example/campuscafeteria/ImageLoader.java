package com.example.campuscafeteria;

import android.content.Context;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.os.Handler;
import android.os.Looper;
import android.util.LruCache;
import android.widget.ImageView;

import java.io.InputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * Asynchronous image loader with memory LruCache and smart fallback drawable resolution
 * so both uploaded website food photos (/storage/uploads/...) and seeded menu items display crisply.
 */
public final class ImageLoader {

    private static final LruCache<String, Bitmap> MEMORY_CACHE;
    private static final ExecutorService IMAGE_EXECUTOR = Executors.newFixedThreadPool(3);
    private static final Handler MAIN_HANDLER = new Handler(Looper.getMainLooper());

    static {
        final int maxMemoryKb = (int) (Runtime.getRuntime().maxMemory() / 1024);
        final int cacheSizeKb = Math.max(4096, maxMemoryKb / 10);
        MEMORY_CACHE = new LruCache<String, Bitmap>(cacheSizeKb) {
            @Override
            protected int sizeOf(String key, Bitmap bitmap) {
                return bitmap.getByteCount() / 1024;
            }
        };
    }

    private ImageLoader() {}

    public static void load(ImageView imageView, String imageUrl, int fallbackResId) {
        if (imageView == null) return;

        int safeFallback = fallbackResId != 0 ? fallbackResId : android.R.drawable.ic_menu_gallery;
        if (imageUrl == null || imageUrl.trim().isEmpty() || "null".equalsIgnoreCase(imageUrl.trim())) {
            imageView.setTag(null);
            imageView.setImageResource(safeFallback);
            return;
        }

        final String cleanUrl = imageUrl.trim();
        Bitmap cached = MEMORY_CACHE.get(cleanUrl);
        if (cached != null) {
            imageView.setTag(cleanUrl);
            imageView.setImageBitmap(cached);
            return;
        }

        imageView.setTag(cleanUrl);
        imageView.setImageResource(safeFallback);

        IMAGE_EXECUTOR.execute(() -> {
            HttpURLConnection conn = null;
            Bitmap decoded = null;
            try {
                conn = (HttpURLConnection) new URL(cleanUrl).openConnection();
                conn.setConnectTimeout(5000);
                conn.setReadTimeout(7000);
                conn.setInstanceFollowRedirects(true);
                if (conn.getResponseCode() == 200) {
                    try (InputStream in = conn.getInputStream()) {
                        decoded = BitmapFactory.decodeStream(in);
                    }
                }
            } catch (Exception ignored) {
            } finally {
                if (conn != null) conn.disconnect();
            }

            if (decoded != null) {
                MEMORY_CACHE.put(cleanUrl, decoded);
                final Bitmap finalBmp = decoded;
                MAIN_HANDLER.post(() -> {
                    if (cleanUrl.equals(imageView.getTag())) {
                        imageView.setImageBitmap(finalBmp);
                    }
                });
            }
        });
    }

    /**
     * Match seeded or English/Khmer menu item names to bundled high-res food photography when no remote image exists.
     */
    public static int resolveFallbackDrawable(Context context, String name, String mobileCategory) {
        String lower = (name != null ? name : "").toLowerCase();
        String resName;

        if (lower.contains("coffee") || lower.contains("latte") || lower.contains("espresso") || lower.contains("កាហ្វេ")) {
            resName = "img_iced_coffee";
        } else if (lower.contains("milk tea") || lower.contains("boba") || lower.contains("តែដោះគោ")) {
            resName = "img_milk_tea";
        } else if (lower.contains("lemon") || lower.contains("orange") || lower.contains("juice") || lower.contains("ក្រូច")) {
            resName = "img_lemon_tea";
        } else if (lower.contains("green tea") || lower.contains("matcha") || lower.contains("tea") || lower.contains("តែ")) {
            resName = "img_green_tea";
        } else if (lower.contains("water") || lower.contains("ទឹកបរិសុទ្ធ")) {
            resName = "img_mineral_water";
        } else if (lower.contains("soda") || lower.contains("cola") || lower.contains("soft")) {
            resName = "img_soft_drinks";
        } else if (lower.contains("noodle soup") || lower.contains("kuy") || lower.contains("tom yum") || lower.contains("soup") || lower.contains("គុយទាវ")) {
            resName = "img_kuy_teav";
        } else if (lower.contains("pad thai") || lower.contains("noodle") || lower.contains("មី")) {
            resName = "img_fried_noodle";
        } else if (lower.contains("porridge") || lower.contains("congee") || lower.contains("បបរ")) {
            resName = "img_rice_porridge";
        } else if (lower.contains("pate") || lower.contains("ប៉ាតេ")) {
            resName = "img_pate_bread";
        } else if (lower.contains("bread") || lower.contains("sandwich") || lower.contains("roll") || lower.contains("នំបុ័ង")) {
            resName = "img_grilled_pork_bread";
        } else if (lower.contains("corn") || lower.contains("salad") || lower.contains("ពោត")) {
            resName = "img_boiled_corn";
        } else if (lower.contains("banana") || lower.contains("mango") || lower.contains("pudding") || lower.contains("sweet") || lower.contains("ចេក")) {
            resName = "img_grilled_banana";
        } else if ("Drinks".equalsIgnoreCase(mobileCategory)) {
            resName = "img_iced_coffee";
        } else if ("Snacks".equalsIgnoreCase(mobileCategory)) {
            resName = "img_grilled_banana";
        } else {
            resName = "img_pork_rice";
        }

        int id = context.getResources().getIdentifier(resName, "drawable", context.getPackageName());
        return id != 0 ? id : android.R.drawable.ic_menu_gallery;
    }
}
