# PayMongo payment links

This feature generates PayMongo-hosted payment links for confirmed, priced bookings.
It requires a PayMongo merchant account and a secret key. Start in test mode.

Add these values to the project's local \`.env\` file.

~~~dotenv
PAYMONGO_SECRET_KEY=sk_test_your_key
PAYMONGO_MODE=test
~~~

Then run from the project folder.

~~~powershell
php artisan config:clear
php artisan migrate
php artisan serve
~~~

The website continues to use its configured MySQL database. Back up an existing database before applying migrations.

## Test a booking

1. Confirm a priced booking in the admin dashboard.
2. Open the booking and select **Generate PayMongo checkout**.
3. A linked customer can open **Pay with PayMongo** from My bookings. For a guest, share the checkout link shown on the admin booking page.
4. Complete a test payment using PayMongo's test environment.
5. Open the admin booking and select **Refresh payment from PayMongo**. The Payments tab and test payment total update after the provider reports a paid transaction.

Live revenue includes recorded live payments only, before fees and refunds. Test payments are shown separately. Booking status and payment status remain separate.

## Operational limitations

Payment updates are on demand. This implementation does not receive PayMongo webhooks or automatically reconcile payments. PayMongo recommends webhooks for production reconciliation. Before accepting live payments, arrange a production integration and reconciliation process with your developer.

If a booking is cancelled, deactivate its unpaid link in the PayMongo dashboard. Refunds and disputes are managed in PayMongo and are not deducted from the gross revenue shown here. A failed link creation can leave a link at PayMongo if the request timed out. Check the PayMongo dashboard before trying again.
