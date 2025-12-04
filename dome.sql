DROP TABLE IF EXISTS "public"."migrations";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS migrations_id_seq;

-- Table Definition
CREATE TABLE "public"."migrations" (
    "id" int4 NOT NULL DEFAULT nextval('migrations_id_seq'::regclass),
    "migration" varchar(255) NOT NULL,
    "batch" int4 NOT NULL,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."password_reset_tokens";
-- Table Definition
CREATE TABLE "public"."password_reset_tokens" (
    "email" varchar(255) NOT NULL,
    "token" varchar(255) NOT NULL,
    "created_at" timestamp(0),
    PRIMARY KEY ("email")
);

DROP TABLE IF EXISTS "public"."sessions";
-- Table Definition
CREATE TABLE "public"."sessions" (
    "id" varchar(255) NOT NULL,
    "user_id" int8,
    "ip_address" varchar(45),
    "user_agent" text,
    "payload" text NOT NULL,
    "last_activity" int4 NOT NULL,
    PRIMARY KEY ("id")
);


-- Indices
CREATE INDEX sessions_user_id_index ON public.sessions USING btree (user_id);
CREATE INDEX sessions_last_activity_index ON public.sessions USING btree (last_activity);

DROP TABLE IF EXISTS "public"."cache";
-- Table Definition
CREATE TABLE "public"."cache" (
    "key" varchar(255) NOT NULL,
    "value" text NOT NULL,
    "expiration" int4 NOT NULL,
    PRIMARY KEY ("key")
);

DROP TABLE IF EXISTS "public"."cache_locks";
-- Table Definition
CREATE TABLE "public"."cache_locks" (
    "key" varchar(255) NOT NULL,
    "owner" varchar(255) NOT NULL,
    "expiration" int4 NOT NULL,
    PRIMARY KEY ("key")
);

DROP TABLE IF EXISTS "public"."jobs";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS jobs_id_seq;

-- Table Definition
CREATE TABLE "public"."jobs" (
    "id" int8 NOT NULL DEFAULT nextval('jobs_id_seq'::regclass),
    "queue" varchar(255) NOT NULL,
    "payload" text NOT NULL,
    "attempts" int2 NOT NULL,
    "reserved_at" int4,
    "available_at" int4 NOT NULL,
    "created_at" int4 NOT NULL,
    PRIMARY KEY ("id")
);


-- Indices
CREATE INDEX jobs_queue_index ON public.jobs USING btree (queue);

DROP TABLE IF EXISTS "public"."users";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS users_id_seq;

-- Table Definition
CREATE TABLE "public"."users" (
    "id" int8 NOT NULL DEFAULT nextval('users_id_seq'::regclass),
    "name" varchar(255) NOT NULL,
    "email" varchar(255) NOT NULL,
    "email_verified_at" timestamp(0),
    "password" varchar(255) NOT NULL,
    "remember_token" varchar(100),
    "created_at" timestamp(0),
    "updated_at" timestamp(0),
    PRIMARY KEY ("id")
);


-- Indices
CREATE UNIQUE INDEX users_email_unique ON public.users USING btree (email);

DROP TABLE IF EXISTS "public"."job_batches";
-- Table Definition
CREATE TABLE "public"."job_batches" (
    "id" varchar(255) NOT NULL,
    "name" varchar(255) NOT NULL,
    "total_jobs" int4 NOT NULL,
    "pending_jobs" int4 NOT NULL,
    "failed_jobs" int4 NOT NULL,
    "failed_job_ids" text NOT NULL,
    "options" text,
    "cancelled_at" int4,
    "created_at" int4 NOT NULL,
    "finished_at" int4,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."failed_jobs";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS failed_jobs_id_seq;

-- Table Definition
CREATE TABLE "public"."failed_jobs" (
    "id" int8 NOT NULL DEFAULT nextval('failed_jobs_id_seq'::regclass),
    "uuid" varchar(255) NOT NULL,
    "connection" text NOT NULL,
    "queue" text NOT NULL,
    "payload" text NOT NULL,
    "exception" text NOT NULL,
    "failed_at" timestamp(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
);


-- Indices
CREATE UNIQUE INDEX failed_jobs_uuid_unique ON public.failed_jobs USING btree (uuid);

DROP TABLE IF EXISTS "public"."sales_invoice_heads";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS sales_invoice_heads_id_seq;

-- Table Definition
CREATE TABLE "public"."sales_invoice_heads" (
    "id" int8 NOT NULL DEFAULT nextval('sales_invoice_heads_id_seq'::regclass),
    "user_id" int8,
    "site_code" varchar(50) NOT NULL,
    "invoice_number" varchar(100) NOT NULL,
    "sales_order_number" varchar(100),
    "type" varchar(50),
    "van_eod_number" varchar(100),
    "cashbill_number" varchar(100),
    "retailer_code" varchar(100),
    "retailer_name" varchar(255),
    "sales_representative_code" varchar(100),
    "invoice_date" date,
    "sales_order_date" date,
    "delivered_date" date,
    "proof_of_delivery_date" date,
    "terms" varchar(100),
    "remarks" text,
    "billing_retailer_code" varchar(100),
    "billing_retailer_name" varchar(255),
    "invoice_discount" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "invoice_discrepancy" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "promotional_discount" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "line_count" int4 NOT NULL DEFAULT 0,
    "net_value" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "remarks2" text,
    "customer_purchase_order_number" varchar(100),
    "last_updated_at" timestamptz(0),
    "upload_status" varchar(20) NOT NULL DEFAULT 'pending'::character varying,
    "uploaded_at" timestamp(0),
    "upload_message" text,
    "is_retailer_valid" bool,
    "is_terms_valid" bool,
    "deleted_at" timestamp(0),
    "created_at" timestamp(0),
    "updated_at" timestamp(0),
    "is_invoice_unique" bool,
    CONSTRAINT "sales_invoice_heads_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL,
    PRIMARY KEY ("id")
);


-- Indices
CREATE INDEX sales_invoice_heads_site_code_index ON public.sales_invoice_heads USING btree (site_code);
CREATE UNIQUE INDEX sales_invoice_heads_invoice_number_unique ON public.sales_invoice_heads USING btree (invoice_number);
CREATE INDEX sales_invoice_heads_sales_order_number_index ON public.sales_invoice_heads USING btree (sales_order_number);
CREATE INDEX sales_invoice_heads_retailer_code_index ON public.sales_invoice_heads USING btree (retailer_code);
CREATE INDEX sales_invoice_heads_sales_representative_code_index ON public.sales_invoice_heads USING btree (sales_representative_code);
CREATE INDEX sales_invoice_heads_invoice_date_index ON public.sales_invoice_heads USING btree (invoice_date);
CREATE INDEX sales_invoice_heads_last_updated_at_index ON public.sales_invoice_heads USING btree (last_updated_at);
CREATE INDEX sales_invoice_heads_upload_status_index ON public.sales_invoice_heads USING btree (upload_status);

DROP TABLE IF EXISTS "public"."sales_invoice_details";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS sales_invoice_details_id_seq;

-- Table Definition
CREATE TABLE "public"."sales_invoice_details" (
    "id" int8 NOT NULL DEFAULT nextval('sales_invoice_details_id_seq'::regclass),
    "user_id" int8,
    "invoice_number" varchar(100) NOT NULL,
    "site_code" varchar(50) NOT NULL,
    "type" varchar(50),
    "line_number" int4 NOT NULL DEFAULT 1,
    "distributor_stock_keeping_unit" varchar(100),
    "unit_quantity" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "unit" varchar(50),
    "eaches_quantity" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "unit_price" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "gross_value" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "discount_percentage" varchar(50),
    "net_value" numeric(18,2) NOT NULL DEFAULT '0'::numeric,
    "last_updated_at" timestamptz(0),
    "deleted_at" timestamp(0),
    "created_at" timestamp(0),
    "updated_at" timestamp(0),
    CONSTRAINT "sales_invoice_details_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE SET NULL,
    CONSTRAINT "sales_invoice_details_invoice_number_foreign" FOREIGN KEY ("invoice_number") REFERENCES "public"."sales_invoice_heads"("invoice_number") ON DELETE CASCADE,
    PRIMARY KEY ("id")
);


-- Indices
CREATE INDEX sales_invoice_details_site_code_index ON public.sales_invoice_details USING btree (site_code);
CREATE INDEX sales_invoice_details_last_updated_at_index ON public.sales_invoice_details USING btree (last_updated_at);

DROP TABLE IF EXISTS "public"."notifications";
-- Table Definition
CREATE TABLE "public"."notifications" (
    "id" uuid NOT NULL,
    "type" varchar(255) NOT NULL,
    "notifiable_type" varchar(255) NOT NULL,
    "notifiable_id" int8 NOT NULL,
    "data" json NOT NULL,
    "read_at" timestamp(0),
    "created_at" timestamp(0),
    "updated_at" timestamp(0),
    PRIMARY KEY ("id")
);


-- Indices
CREATE INDEX notifications_notifiable_type_notifiable_id_index ON public.notifications USING btree (notifiable_type, notifiable_id);

DROP TABLE IF EXISTS "public"."imports";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS imports_id_seq;

-- Table Definition
CREATE TABLE "public"."imports" (
    "id" int8 NOT NULL DEFAULT nextval('imports_id_seq'::regclass),
    "completed_at" timestamp(0),
    "file_name" varchar(255) NOT NULL,
    "file_path" varchar(255) NOT NULL,
    "importer" varchar(255) NOT NULL,
    "processed_rows" int4 NOT NULL DEFAULT 0,
    "total_rows" int4 NOT NULL,
    "successful_rows" int4 NOT NULL DEFAULT 0,
    "user_id" int8 NOT NULL,
    "created_at" timestamp(0),
    "updated_at" timestamp(0),
    CONSTRAINT "imports_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE CASCADE,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."exports";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS exports_id_seq;

-- Table Definition
CREATE TABLE "public"."exports" (
    "id" int8 NOT NULL DEFAULT nextval('exports_id_seq'::regclass),
    "completed_at" timestamp(0),
    "file_disk" varchar(255) NOT NULL,
    "file_name" varchar(255),
    "exporter" varchar(255) NOT NULL,
    "processed_rows" int4 NOT NULL DEFAULT 0,
    "total_rows" int4 NOT NULL,
    "successful_rows" int4 NOT NULL DEFAULT 0,
    "user_id" int8 NOT NULL,
    "created_at" timestamp(0),
    "updated_at" timestamp(0),
    CONSTRAINT "exports_user_id_foreign" FOREIGN KEY ("user_id") REFERENCES "public"."users"("id") ON DELETE CASCADE,
    PRIMARY KEY ("id")
);

DROP TABLE IF EXISTS "public"."failed_import_rows";
-- Sequence and defined type
CREATE SEQUENCE IF NOT EXISTS failed_import_rows_id_seq;

-- Table Definition
CREATE TABLE "public"."failed_import_rows" (
    "id" int8 NOT NULL DEFAULT nextval('failed_import_rows_id_seq'::regclass),
    "data" json NOT NULL,
    "import_id" int8 NOT NULL,
    "validation_error" text,
    "created_at" timestamp(0),
    "updated_at" timestamp(0),
    CONSTRAINT "failed_import_rows_import_id_foreign" FOREIGN KEY ("import_id") REFERENCES "public"."imports"("id") ON DELETE CASCADE,
    PRIMARY KEY ("id")
);

INSERT INTO "public"."migrations" ("id", "migration", "batch") VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2025_12_01_051740_create_sales_invoice_heads_table', 1),
(5, '2025_12_01_052400_create_sales_invoice_details_table', 1),
(6, '2025_12_01_053532_create_notifications_table', 1),
(7, '2025_12_01_054951_create_imports_table', 1),
(8, '2025_12_01_054952_create_exports_table', 1),
(9, '2025_12_01_054953_create_failed_import_rows_table', 1),
(10, '2025_12_04_110513_add_is_invoice_unique_to_sales_invoice_heads_table', 1);














