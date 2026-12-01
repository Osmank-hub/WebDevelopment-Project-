CREATE TABLE IF NOT EXISTS events(id INTEGER PRIMARY KEY,title TEXT NOT NULL,description TEXT NOT NULL,event_date TEXT NOT NULL,capacity INTEGER NOT NULL CHECK(capacity>0));
CREATE TABLE IF NOT EXISTS registrations(user_id INTEGER REFERENCES users(id),event_id INTEGER REFERENCES events(id) ON DELETE CASCADE,attended INTEGER DEFAULT 0,PRIMARY KEY(user_id,event_id));
CREATE TABLE IF NOT EXISTS resources(id INTEGER PRIMARY KEY,title TEXT NOT NULL,category TEXT NOT NULL,description TEXT NOT NULL,url TEXT NOT NULL);
CREATE TABLE IF NOT EXISTS progress(user_id INTEGER REFERENCES users(id),resource_id INTEGER REFERENCES resources(id) ON DELETE CASCADE,PRIMARY KEY(user_id,resource_id));
CREATE TABLE IF NOT EXISTS posts(id INTEGER PRIMARY KEY,user_id INTEGER REFERENCES users(id),body TEXT NOT NULL,parent_id INTEGER REFERENCES posts(id) ON DELETE CASCADE,created_at TEXT DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS mentorship(id INTEGER PRIMARY KEY,user_id INTEGER REFERENCES users(id),mentor_id INTEGER REFERENCES users(id),status TEXT DEFAULT 'pending',UNIQUE(user_id,mentor_id));
CREATE TABLE IF NOT EXISTS audit(id INTEGER PRIMARY KEY,user_id INTEGER REFERENCES users(id),action TEXT NOT NULL,created_at TEXT DEFAULT CURRENT_TIMESTAMP);

CREATE INDEX IF NOT EXISTS idx_events_date ON events(event_date);
CREATE INDEX IF NOT EXISTS idx_reg_event ON registrations(event_id);
CREATE INDEX IF NOT EXISTS idx_progress_resource ON progress(resource_id);
CREATE INDEX IF NOT EXISTS idx_posts_parent ON posts(parent_id);
CREATE INDEX IF NOT EXISTS idx_mentor ON mentorship(mentor_id,status);
