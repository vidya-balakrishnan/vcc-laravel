<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Baseline mirror of the existing VCC portal tables (vcc_portal dump, 2026-12-15):
 * sites, users, manuals_category, manuals.
 *
 * The shared VCC database already contains these tables; it is the source of
 * truth and this migration must NEVER run against it (DB_PROTECTED blocks it).
 * It exists only so disposable databases (tests, local SQLite) have the same
 * structure. Keep it in sync with the real schema; do not add columns here
 * without an approved change to the real database.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('sites', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('siteNum', 3)->nullable()->index();
            $table->string('siteName', 100)->nullable();
            $table->string('siteEmail', 100)->nullable();
            $table->integer('defaultSmsCarrier')->nullable();
            $table->string('xcallyReplicationDatabase', 50)->nullable();
            $table->string('xcallyServer', 50)->nullable();
            $table->string('xcallyDatabase', 50)->nullable();
            $table->string('xcallyUser', 50)->nullable();
            $table->string('xcallyPass', 250)->nullable();
            $table->string('xcallyURL', 250)->nullable();
            $table->string('xcallyURLNode2', 250)->nullable();
            $table->string('xcallyURLNode3', 250)->nullable();
            $table->string('xcallyURL2', 250)->nullable();
            $table->string('oaReplicationDatabase', 50)->nullable();
            $table->string('oaServer', 50)->nullable();
            $table->string('oaDatabase', 50)->nullable();
            $table->string('oaUser', 50)->nullable();
            $table->string('oaPass', 250)->nullable();
            $table->string('savccReplicationDatabase', 50)->nullable();
            $table->string('slaveName', 50)->nullable();
            $table->tinyInteger('isMotion')->nullable()->default(0);
            $table->string('pem', 100)->nullable();
            $table->tinyInteger('status')->nullable()->default(1);
            $table->string('tz', 50)->nullable();
            $table->dateTime('lastOutboundUpdate')->nullable();
            $table->dateTime('lastOutboundFix')->nullable();
            $table->dateTime('lastOutboundRepair')->nullable();
            $table->integer('dateTimeFieldMinsOffset')->nullable()->default(0);
            $table->dateTime('lastCallDataBuild')->nullable();
            $table->tinyInteger('isOAexcluded')->nullable()->default(0);
            $table->tinyInteger('skipPhoneDID')->nullable()->default(0);
            $table->tinyInteger('isCallDataBuildRunning')->nullable()->default(0);
            $table->tinyInteger('is24x7')->nullable()->default(1);
            $table->tinyInteger('isMotionV2')->nullable()->default(0);
            $table->tinyInteger('hasSegmentLog')->nullable()->default(0);
            $table->boolean('ignoreInMonitoringApps')->nullable();
            $table->boolean('ignoreAlert')->nullable();
            $table->tinyInteger('triggerMins')->nullable()->default(15);
            $table->tinyInteger('MonToFriOpen')->nullable();
            $table->tinyInteger('MonToFriClose')->nullable();
            $table->tinyInteger('SatOpen')->nullable();
            $table->tinyInteger('SatClose')->nullable();
            $table->tinyInteger('SunOpen')->nullable();
            $table->tinyInteger('SunClose')->nullable();
            $table->tinyInteger('txtChatDispatch')->nullable()->default(1);
            $table->tinyInteger('answerMyTexts')->nullable()->default(1);
            $table->string('oaDatabase2', 50)->nullable();
            $table->string('oaUrl', 100)->nullable();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id');
            $table->text('username');
            $table->text('password')->nullable();
            $table->string('fname', 50)->nullable();
            $table->string('lname', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->tinyInteger('type')->nullable()->default(1)->index();
            $table->string('account', 15000)->nullable();
            $table->integer('site')->nullable()->index('FK_users_sites');
            $table->tinyInteger('multiSite')->nullable()->default(0);
            $table->string('siteList', 500)->nullable();
            $table->tinyInteger('callLogs')->nullable()->default(0);
            $table->tinyInteger('recordings')->nullable()->default(0);
            $table->tinyInteger('reports')->nullable()->default(0);
            $table->string('reportList', 1000)->nullable();
            $table->tinyInteger('dispatch')->nullable()->default(0);
            $table->string('callTypes', 1000)->nullable();
            $table->tinyInteger('onCall')->nullable()->default(0);
            $table->tinyInteger('sites')->nullable()->default(0);
            $table->tinyInteger('systemAdmins')->nullable()->default(0);
            $table->tinyInteger('siteAdmins')->nullable()->default(0);
            $table->tinyInteger('LDAP')->nullable()->default(0);
            $table->tinyInteger('agents')->nullable()->default(0);
            $table->tinyInteger('manuals')->nullable()->default(0);
            $table->timestamp('modified')->nullable()->useCurrent();
            $table->tinyInteger('segmentLog')->nullable()->default(0);

            $table->foreign('site', 'users_ibfk_1')->references('id')->on('sites')->cascadeOnDelete();
        });

        Schema::create('manuals_category', function (Blueprint $table): void {
            $table->increments('anID');
            $table->string('catName', 250)->nullable();
            $table->integer('sort')->nullable()->index();
        });

        Schema::create('manuals', function (Blueprint $table): void {
            $table->increments('anID');
            $table->string('name', 100)->nullable();
            $table->text('description')->nullable();
            $table->string('fileName', 250)->nullable();
            $table->integer('type')->nullable()->default(1)->index();
            $table->integer('category')->nullable()->default(1)->index('FK_manuals_manuals_category');
            $table->timestamp('modified')->nullable()->useCurrent();

            $table->foreign('category', 'FK_manuals_manuals_category')->references('anID')->on('manuals_category');
        });

        Schema::create('call_comments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('vcc_unique_id', 255)->index('idx_vcc_unique_id');
            $table->text('comment');
            $table->integer('site')->index('idx_site');
            $table->string('updated_by', 255)->index('idx_updated_by');
            $table->timestamp('updated_at')->useCurrent();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('survey_dids', function (Blueprint $table): void {
            $table->increments('anID');
            $table->string('siteNum', 3)->nullable();
            $table->string('siteName', 100)->nullable();
            $table->string('Account', 100)->nullable();
            $table->string('did', 50)->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survey_dids');
        Schema::dropIfExists('call_comments');
        Schema::dropIfExists('manuals');
        Schema::dropIfExists('manuals_category');
        Schema::dropIfExists('users');
        Schema::dropIfExists('sites');
    }
};
