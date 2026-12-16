package com.example.campuscafeteria;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;

import java.util.ArrayList;
import java.util.List;

/**
 * Local SQLite cache for synced orders from the CampusBite Laravel API so students can
 * view their order history immediately on launch and while temporarily offline.
 */
public class DatabaseHelper extends SQLiteOpenHelper {

    private static final String DATABASE_NAME = "CampusCafeteria.db";
    private static final int DATABASE_VERSION = 2;

    // Table Orders
    public static final String TABLE_ORDERS = "orders";
    public static final String COL_ORDER_ID = "id";
    public static final String COL_SERVER_ID = "server_id";
    public static final String COL_DATE = "date";
    public static final String COL_STATUS = "status";
    public static final String COL_ITEMS_SUMMARY = "items_summary";
    public static final String COL_TOTAL = "total";
    public static final String COL_TOTAL_USD = "total_usd";
    public static final String COL_PAYMENT_STATUS = "payment_status";
    public static final String COL_PAYMENT_METHOD = "payment_method";
    public static final String COL_STUDENT_ID = "student_id";
    public static final String COL_PICKUP_TIME = "pickup_time";
    public static final String COL_PICKUP_CODE = "pickup_code";
    public static final String COL_COUNTER_NAME = "counter_name";
    public static final String COL_CAN_CANCEL = "can_cancel";

    // Table Order Items
    public static final String TABLE_ORDER_ITEMS = "order_items";
    public static final String COL_ITEM_ROW_ID = "row_id";
    public static final String COL_FK_ORDER_ID = "order_id";
    public static final String COL_FOOD_ID = "food_id";
    public static final String COL_FOOD_NAME = "food_name";
    public static final String COL_PRICE = "price";
    public static final String COL_QUANTITY = "quantity";
    public static final String COL_IMAGE_URL = "image_url";

    public DatabaseHelper(Context context) {
        super(context, DATABASE_NAME, null, DATABASE_VERSION);
    }

    @Override
    public void onCreate(SQLiteDatabase db) {
        String createOrdersTable = "CREATE TABLE " + TABLE_ORDERS + " (" +
                COL_ORDER_ID + " TEXT PRIMARY KEY, " +
                COL_SERVER_ID + " INTEGER DEFAULT 0, " +
                COL_DATE + " TEXT, " +
                COL_STATUS + " TEXT, " +
                COL_ITEMS_SUMMARY + " TEXT, " +
                COL_TOTAL + " INTEGER, " +
                COL_TOTAL_USD + " REAL DEFAULT 0, " +
                COL_PAYMENT_STATUS + " TEXT, " +
                COL_PAYMENT_METHOD + " TEXT, " +
                COL_STUDENT_ID + " TEXT, " +
                COL_PICKUP_TIME + " TEXT, " +
                COL_PICKUP_CODE + " TEXT, " +
                COL_COUNTER_NAME + " TEXT, " +
                COL_CAN_CANCEL + " INTEGER DEFAULT 0" +
                ")";

        String createItemsTable = "CREATE TABLE " + TABLE_ORDER_ITEMS + " (" +
                COL_ITEM_ROW_ID + " INTEGER PRIMARY KEY AUTOINCREMENT, " +
                COL_FK_ORDER_ID + " TEXT, " +
                COL_FOOD_ID + " TEXT, " +
                COL_FOOD_NAME + " TEXT, " +
                COL_PRICE + " INTEGER, " +
                COL_QUANTITY + " INTEGER, " +
                COL_IMAGE_URL + " TEXT" +
                ")";

        db.execSQL(createOrdersTable);
        db.execSQL(createItemsTable);
    }

    @Override
    public void onUpgrade(SQLiteDatabase db, int oldVersion, int newVersion) {
        db.execSQL("DROP TABLE IF EXISTS " + TABLE_ORDERS);
        db.execSQL("DROP TABLE IF EXISTS " + TABLE_ORDER_ITEMS);
        onCreate(db);
    }

    public void replaceAllOrders(List<HomeActivity.OrderModel> orders) {
        SQLiteDatabase db = this.getWritableDatabase();
        db.beginTransaction();
        try {
            db.delete(TABLE_ORDER_ITEMS, null, null);
            db.delete(TABLE_ORDERS, null, null);
            if (orders != null) {
                for (HomeActivity.OrderModel order : orders) {
                    insertOrderInternal(db, order);
                }
            }
            db.setTransactionSuccessful();
        } finally {
            db.endTransaction();
        }
    }

    public void insertOrder(HomeActivity.OrderModel order) {
        SQLiteDatabase db = this.getWritableDatabase();
        db.beginTransaction();
        try {
            db.delete(TABLE_ORDER_ITEMS, COL_FK_ORDER_ID + "=?", new String[]{order.id});
            insertOrderInternal(db, order);
            db.setTransactionSuccessful();
        } finally {
            db.endTransaction();
        }
    }

    private void insertOrderInternal(SQLiteDatabase db, HomeActivity.OrderModel order) {
        ContentValues cv = new ContentValues();
        cv.put(COL_ORDER_ID, order.id);
        cv.put(COL_SERVER_ID, order.serverId);
        cv.put(COL_DATE, order.date);
        cv.put(COL_STATUS, order.status);
        cv.put(COL_ITEMS_SUMMARY, order.itemsSummary);
        cv.put(COL_TOTAL, order.total);
        cv.put(COL_TOTAL_USD, order.totalUsd);
        cv.put(COL_PAYMENT_STATUS, order.paymentStatus);
        cv.put(COL_PAYMENT_METHOD, order.paymentMethod);
        cv.put(COL_STUDENT_ID, order.studentId);
        cv.put(COL_PICKUP_TIME, order.pickupTime);
        cv.put(COL_PICKUP_CODE, order.pickupCode);
        cv.put(COL_COUNTER_NAME, order.counterName);
        cv.put(COL_CAN_CANCEL, order.canCancel ? 1 : 0);

        db.insertWithOnConflict(TABLE_ORDERS, null, cv, SQLiteDatabase.CONFLICT_REPLACE);

        if (order.items != null) {
            for (HomeActivity.CartItem item : order.items) {
                ContentValues itemCv = new ContentValues();
                itemCv.put(COL_FK_ORDER_ID, order.id);
                itemCv.put(COL_FOOD_ID, item.id);
                itemCv.put(COL_FOOD_NAME, item.name);
                itemCv.put(COL_PRICE, item.price);
                itemCv.put(COL_QUANTITY, item.quantity);
                itemCv.put(COL_IMAGE_URL, item.imageUrl);
                db.insert(TABLE_ORDER_ITEMS, null, itemCv);
            }
        }
    }

    public List<HomeActivity.OrderModel> getAllOrders() {
        List<HomeActivity.OrderModel> list = new ArrayList<>();
        SQLiteDatabase db = this.getReadableDatabase();
        Cursor cursor = db.rawQuery("SELECT * FROM " + TABLE_ORDERS, null);

        if (cursor.moveToFirst()) {
            do {
                String id = cursor.getString(cursor.getColumnIndexOrThrow(COL_ORDER_ID));
                int serverId = cursor.getInt(cursor.getColumnIndexOrThrow(COL_SERVER_ID));
                String date = cursor.getString(cursor.getColumnIndexOrThrow(COL_DATE));
                String status = cursor.getString(cursor.getColumnIndexOrThrow(COL_STATUS));
                String summary = cursor.getString(cursor.getColumnIndexOrThrow(COL_ITEMS_SUMMARY));
                int total = cursor.getInt(cursor.getColumnIndexOrThrow(COL_TOTAL));
                double totalUsd = cursor.getDouble(cursor.getColumnIndexOrThrow(COL_TOTAL_USD));
                String paymentStatus = cursor.getString(cursor.getColumnIndexOrThrow(COL_PAYMENT_STATUS));
                String paymentMethod = cursor.getString(cursor.getColumnIndexOrThrow(COL_PAYMENT_METHOD));
                String studentId = cursor.getString(cursor.getColumnIndexOrThrow(COL_STUDENT_ID));
                String pickupTime = cursor.getString(cursor.getColumnIndexOrThrow(COL_PICKUP_TIME));
                String pickupCode = cursor.getString(cursor.getColumnIndexOrThrow(COL_PICKUP_CODE));
                String counterName = cursor.getString(cursor.getColumnIndexOrThrow(COL_COUNTER_NAME));
                boolean canCancel = cursor.getInt(cursor.getColumnIndexOrThrow(COL_CAN_CANCEL)) == 1;

                List<HomeActivity.CartItem> items = getOrderItems(id);

                HomeActivity.OrderModel order = new HomeActivity.OrderModel(
                        id, date, status, summary, total, items, paymentStatus, paymentMethod, studentId, pickupTime
                );
                order.serverId = serverId;
                order.totalUsd = totalUsd;
                order.pickupCode = pickupCode;
                order.counterName = counterName;
                order.canCancel = canCancel;
                list.add(order);
            } while (cursor.moveToNext());
        }
        cursor.close();
        return list;
    }

    private List<HomeActivity.CartItem> getOrderItems(String orderId) {
        List<HomeActivity.CartItem> items = new ArrayList<>();
        SQLiteDatabase db = this.getReadableDatabase();
        Cursor cursor = db.rawQuery("SELECT * FROM " + TABLE_ORDER_ITEMS + " WHERE " + COL_FK_ORDER_ID + "=?", new String[]{orderId});

        if (cursor.moveToFirst()) {
            do {
                String foodId = cursor.getString(cursor.getColumnIndexOrThrow(COL_FOOD_ID));
                String foodName = cursor.getString(cursor.getColumnIndexOrThrow(COL_FOOD_NAME));
                int price = cursor.getInt(cursor.getColumnIndexOrThrow(COL_PRICE));
                int quantity = cursor.getInt(cursor.getColumnIndexOrThrow(COL_QUANTITY));
                String imageUrl = cursor.getString(cursor.getColumnIndexOrThrow(COL_IMAGE_URL));

                HomeActivity.CartItem ci = new HomeActivity.CartItem(foodId, foodName, price);
                ci.quantity = quantity;
                ci.imageUrl = imageUrl;
                items.add(ci);
            } while (cursor.moveToNext());
        }
        cursor.close();
        return items;
    }

    public void clearAll() {
        SQLiteDatabase db = this.getWritableDatabase();
        db.delete(TABLE_ORDER_ITEMS, null, null);
        db.delete(TABLE_ORDERS, null, null);
    }
}
