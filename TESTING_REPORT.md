# Testing Report — Student Portal Web Application

## Testing basis
This report records the intended verification steps and the implementation status. The PHP file was generated and its syntax was checked previously. A live browser/database session was not run in this preparation environment. Therefore, the runtime cases below are marked **Assumed / to verify**, not falsely reported as passed.

| No. | Lecturer's requirement | Implemented feature | Status |
|---:|---|---|---|
| 1 | Landing page with link to form | Home page with Register link | Implemented; runtime assumed |
| 2 | All form information | Image, names, email, DOB, gender, phone, address, state, LGA, next of kin, JAMB | Implemented; runtime assumed |
| 3 | Navigation between pages | Header navigation and dashboard/back links | Implemented; runtime assumed |
| 4 | Message after submission | Flash success/error message | Implemented; runtime assumed |
| 5 | Dashboard table fields | Name, gender, JAMB score, admission status | Implemented; runtime assumed |
| 6 | Per-row view button | View link for each student ID | Implemented; runtime assumed |
| 7 | Search/filter | Name, admission status, gender, min/max JAMB score | Implemented; runtime assumed |
| 8 | Full details and profile image | Individual profile page | Implemented; runtime assumed |
| 9 | Admission checkbox | Checkbox on individual view page | Implemented; runtime assumed |
| 10 | Status reflects on dashboard | POST update persists status in database | Implemented; runtime assumed |
| 11 | Database-backed pages work | PDO SQLite and prepared statements | Implemented; runtime assumed |

## Manual verification procedure
1. Start Apache (or run `php -S localhost:8000`) with PHP 8+, PDO_SQLite and Fileinfo enabled.
2. Open the portal and confirm the landing page appears.
3. Select Register and confirm all requested fields are visible.
4. Submit an incomplete form and confirm validation prevents submission.
5. Submit a complete form with a valid image and confirm a success message appears.
6. Open Dashboard and confirm the student appears with name, gender, JAMB score and admission status.
7. Search by part of the student's name; confirm matching results only.
8. Filter by admission status and gender; add minimum/maximum JAMB scores and confirm combined filters work.
9. Open View for the student; confirm every submitted field and image appear.
10. Check the admission checkbox and save. Return to Dashboard and confirm status is Admitted.
11. Clear the checkbox and save. Return to Dashboard and confirm status is Undecided.
12. Try registering the same email again; confirm the duplicate is rejected.
13. Try an unsupported or oversized image; confirm it is rejected.

## Known limitation
The linked lecturer JSON was not included in the available project files. The state field uses a built-in list; Local Government Area is a text input, not a state-dependent JSON dropdown. Integrate the exact lecturer-provided JSON if that behaviour is part of the marking specification.

## Final verification
Do not mark this report as fully passed until the above manual checks have been run on the target computer.
