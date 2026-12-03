# Mobile product requests API

The native app uses the existing `posts`, `post_media`, `comments`, and `likes` tables. No migration is required.

All endpoints below are under `/api/v1`, require `Authorization: Bearer <mobile token>` with the `mobile:account` ability, and return JSON. Guests and web-session-only callers are not accepted.

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/posts?per_page=10&page=1&q=...` | List/search product requests |
| POST | `/posts` | Create a request (`multipart/form-data`, `caption`, optional `images[]`) |
| GET | `/posts/{post}/comments` | List a request's comments |
| POST | `/posts/{post}/comments` | Add a comment (`comment`) |
| POST | `/posts/{post}/like` | Toggle the current user's like |
| DELETE | `/posts/{post}` | Delete the current user's own request |
| DELETE | `/comments/{comment}` | Delete the current user's own comment |

Uploads are limited to 5 images, JPG/JPEG/PNG/WebP, 5 MB per image. Caption length is 5–2,000 characters; comments are 1–1,000 characters. Public responses expose only the author's ID, display name and profile-photo URL, never email, phone, billing or token fields.

The product catalog's empty search state links to `/requests` and carries the search phrase into the composer. The app requires an authenticated mobile session to view or create requests. The new API client FormData branch deliberately leaves the multipart boundary to `fetch`.
