-- PostgreSQL
-- Customer-made prompt assistants get a version history, and assistants get chat threads.
-- Apply once on an existing database. Idempotent (IF NOT EXISTS everywhere).

BEGIN;

-- ---------------------------------------------------------------------------
-- ai_available_helper_versions: immutable copy of every published prompt version
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ai_available_helper_versions (
    id                      bigserial PRIMARY KEY,
    uuid                    uuid NOT NULL DEFAULT gen_random_uuid(),
    ai_available_helper_id  bigint NOT NULL,
    version                 integer NOT NULL,
    name                    text NOT NULL,
    system_prompt           text NOT NULL,
    user_prompt_template    text,
    input_schema            json,
    response_format         text NOT NULL DEFAULT 'json',
    response_schema         json,
    temperature             real NOT NULL DEFAULT 0.7,
    default_model           text,
    changelog               text,
    iam_user_id             bigint,
    created_at              timestamp with time zone NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_ai_available_helper_versions UNIQUE (ai_available_helper_id, version)
);

COMMENT ON TABLE ai_available_helper_versions IS 'Snapshot of a prompt assistant at each version; ai_available_helpers always holds the latest.';

-- ---------------------------------------------------------------------------
-- ai_sessions: a chat thread of one assistant (its messages are ai_conversations rows)
-- ---------------------------------------------------------------------------
ALTER TABLE ai_sessions
    ADD COLUMN IF NOT EXISTS ai_available_helper_id bigint,
    ADD COLUMN IF NOT EXISTS helper_version         integer,
    ADD COLUMN IF NOT EXISTS title                  text;

COMMENT ON COLUMN ai_sessions.helper_version IS 'Prompt version the thread is pinned to; every reply in the thread uses it.';

CREATE INDEX IF NOT EXISTS idx_ai_sessions_helper
    ON ai_sessions (ai_available_helper_id, iam_account_id);

COMMIT;
