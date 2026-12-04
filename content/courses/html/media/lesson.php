<h2>Understand the topic</h2>
<p>Web media combines a container format, encoded streams, and playback support. A filename extension alone does not guarantee every browser can decode a resource. Use native audio and video controls, provide alternative sources when necessary, and plan captions, transcripts, and descriptions. Media should support the lesson without forcing visitors to download or play it automatically.</p>
<h2>Worked example</h2>
<pre><code>&lt;figure&gt;
  &lt;audio controls preload=&quot;none&quot; src=&quot;/course-audio.php&quot;&gt;
    Your browser does not support audio playback.
  &lt;/audio&gt;
  &lt;figcaption&gt;Example audio source; replace the URL with your own recording.&lt;/figcaption&gt;
&lt;/figure&gt;</code></pre>
<p>This source example intentionally names a resource you must supply. controls provides native playback UI, and preload=&quot;none&quot; asks the browser to avoid preloading the recording.</p>
<h2>Practice</h2>
<p>List the accessible alternatives needed for a spoken instructional video.</p>
<details><summary>Show a suggested answer</summary><pre><code>Provide accurate captions, a transcript, and descriptions of important visual information that the speech does not explain.</code></pre></details>
<h2>Common mistake</h2>
<p>Do not assume fallback text inside audio or video is a complete transcript for browsers that support the element.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
