
echo "Update Configuration"
echo "--------------------"
DIR="/var/www/config"

# session.php 				- No update
# common/db.php
# common/frame.php
# common/log.php
cp common/db.php $DIR/common/
cp common/frame.php $DIR/common/
cp common/log.php $DIR/common/

# test/						- No update, wird nicht benoetigt?

# produkte/db.php			- No update
# produkte/frame.php
# produkte/frame_web.php
# produkte/log.php
# produkte/produkte.php
# produkte/sql.php
cat $DIR/produkte/db-login.part produkte/db-sql.part > $DIR/produkte/db.php
cp produkte/frame.php $DIR/produkte/
cp produkte/frame_web.php $DIR/produkte/
cp produkte/log.php $DIR/produkte/
# cp produkte/produkte.php $DIR/produkte/
cp produkte/sql.php $DIR/produkte/

