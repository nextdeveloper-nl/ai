-- PostgreSQL
-- A provider an account owns can still be one of the platform's own upstreams. Only ai-admin sets the flag.
ALTER TABLE ai_llm_providers ADD COLUMN IF NOT EXISTS is_public boolean NOT NULL DEFAULT false;
