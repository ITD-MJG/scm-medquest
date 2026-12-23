# User signature

**Why:** collect each user's signature now; exported PDFs will use it later (not part of this change).

## Design
- `users.signature`: nullable string, path on the private `local` disk (`signatures/…png`).
- New profile page (`/next/profile`): Signature section with **Draw** (canvas, Clear) and **Upload** (PNG/JPG, max 2 MB, max 4096×4096) tabs, saved with the rest of the form.
- Both are re-encoded to PNG (GD), fitted within 800×400, transparency kept, JPEG rotation applied.
- Current signature shown with **Remove**. Replacing, removing or deleting the user deletes the old file.
- `GET /next/profile/signature` serves only the signed-in user's own image.
- Not shown in the Users list. Printouts and sign-off text unchanged.

## Approaches
- Own canvas script (chosen): no dependency, slightly rougher lines.
- `signature_pad` library: smoother, one more package.
