import sys
import os
import json
from sentence_transformers import SentenceTransformer

def log(msg):
    with open("embed.log", "a") as log_file:
        log_file.write(msg + "\n")

try:
    log("STARTED")

    if len(sys.argv) != 3:
        log("Usage error: Expected 2 args, got " + str(len(sys.argv)))
        sys.exit(1)

    post_text = sys.argv[1]
    post_id = sys.argv[2]

    log(f"Input Text: {post_text}")
    log(f"Post ID: {post_id}")

    model = SentenceTransformer('all-MiniLM-L6-v2')
    log("Model loaded")

    embedding = model.encode(post_text)
    log("Embedding generated")

    embeddings_path = os.path.join(os.path.dirname(__file__), 'embeddings', 'embeddings.json')

    if os.path.exists(embeddings_path):
        with open(embeddings_path, 'r') as f:
            try:
                embeddings = json.load(f) or {}
                log("Loaded existing embeddings.json")
            except:
                embeddings = {}
                log("Failed to decode existing embeddings.json, starting fresh")
    else:
        embeddings = {}
        log("No existing embeddings.json, creating new")

    embeddings[str(post_id)] = ",".join(str(x) for x in embedding.tolist())
    log("Embedding stored for post " + str(post_id))

    with open(embeddings_path, 'w') as f:
        json.dump(embeddings, f)
        log("embeddings.json written")

    print("SUCCESS")
    log("SUCCESS")

except Exception as e:
    error_msg = f"ERROR: {str(e)}"
    print(error_msg)
    log(error_msg)