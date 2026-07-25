<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            // 3-5 short bullets — rendered as the "Key Takeaways" callout at
            // the top of the article. Same shape/spirit as NewsPost's column.
            $table->json('key_takeaways')->nullable()->after('sections');

            // Same {q, a} shape as MoneyPage.faq — reuses SeoService's
            // existing FAQPage @graph-folding logic (see forMoneyPage()).
            $table->json('faq')->nullable()->after('key_takeaways');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['key_takeaways', 'faq']);
        });
    }
};
