## Run
cp .env.example .env
set DB_*
php artisan migrate
php artisan serve

## End points
POST /api/import-users (multipart file 'csv')
POSt /api/import-users-alt


## run
curl -X POST
http://127.0.0.1:8000/api/import-users \ -F "csv=@storage/app/users.csv"