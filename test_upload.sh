#!/bin/bash
# Create a small test file
echo "test content" > test_file.txt

# Test upload to the PHP server
echo "Testing file upload to PHP server..."
curl -X POST -F "file=@test_file.txt" http://localhost:5000/index.php 2>/dev/null | head -20

# Check if links.json was created/updated
echo -e "\n--- Checking links.json ---"
if [ -f links.json ]; then
  echo "✓ links.json exists:"
  cat links.json
else
  echo "✗ links.json not found"
fi

rm -f test_file.txt
